<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use App\Models\ChampionshipAwardCategory;
use App\Models\ChampionshipAwardResult;
use Illuminate\Support\Collection;

class ChampionshipAwardService
{
    public function __construct(
        private readonly ChampionshipStatisticsService $statistics,
        private readonly ChampionshipAuditService $audit,
    ) {}

    public function seed(Championship $championship): void
    {
        $categories = [
            ['Bola de Ouro', 'Reconhece o jogador mais completo da competição: avalie regularidade, impacto nos resultados, qualidade técnica e contribuição para a equipe.', 'vote', false],
            ['Revelação do Campeonato', 'Escolha quem mais surpreendeu em relação ao que se esperava, considerando evolução, boas atuações e confiança ao longo dos jogos.', 'vote', false],
            ['Garçom do Campeonato', 'Premia quem mais criou chances claras para os companheiros, considerando assistências oficiais, visão de jogo e qualidade no último passe.', 'statistic', false],
            ['Paredão do Campeonato', 'Escolha o goleiro que mais protegeu a equipe, considerando defesas difíceis, segurança nas saídas, posicionamento e gols evitados.', 'vote', true],
            ['Xerifão do Campeonato', 'Premia o defensor mais consistente: considere desarmes, antecipações, cobertura, força nos duelos e organização da defesa.', 'vote', false],
            ['Artilheiro do Campeonato', 'Reconhece automaticamente quem marcou mais gols válidos nas partidas finalizadas; gols contra e pênaltis da disputa não entram na conta.', 'statistic', false],
            ['Craque da Galera', 'Escolha o participante que mais empolgou o grupo pelo talento, personalidade em campo e momentos que marcaram o campeonato.', 'vote', false],
            ['Bagre de Ouro', 'Prêmio de resenha para quem acumulou os lances mais atrapalhados ou decisões infelizes; leve em conta o conjunto, sem transformar um erro isolado em critério.', 'vote', false],
            ['Decepção do Campeonato', 'Escolha quem ficou mais abaixo do desempenho que o grupo esperava, considerando participação, regularidade e influência nos jogos.', 'vote', false],
            ['Pipoqueiro do Campeonato', 'Prêmio bem-humorado para quem menos apareceu nos momentos de maior pressão, especialmente em jogos equilibrados ou decisivos.', 'vote', false],
            ['Avenida do Campeonato', 'Escolha quem mais deixou espaço para os ataques adversários, considerando posicionamento, recomposição e proteção da própria área.', 'vote', false],
            ['Chato do Campeonato', 'Prêmio de resenha para quem mais insistiu em reclamações, discussões ou provocações durante os jogos, sempre mantendo a brincadeira entre amigos.', 'vote', false],
            ['Prêmio Felipe Melo', 'Prêmio bem-humorado para o jogador mais intenso e faltoso: considere entradas duras, disputas no limite e discussões em campo.', 'vote', false],
        ];

        foreach ($categories as [$name, $description, $type, $goalkeepersOnly]) {
            $category = ChampionshipAwardCategory::firstOrNew(['championship_id' => $championship->id, 'name' => $name]);
            $isNew = ! $category->exists;
            $category->fill([
                'description' => $description,
                'type' => $type,
                'goalkeepers_only' => $goalkeepersOnly,
                'is_active' => true,
            ]);
            if ($isNew) {
                $category->voting_open = $type === 'vote';
            }
            $category->save();
        }
    }

    /** Categorias ativas com resultados e candidatos elegíveis (Paredão: só goleiros). */
    public function categoriesWithCandidates(Championship $championship): Collection
    {
        $participants = $championship->players()->with('player')->get();

        return $championship->awardCategories()->available()->with('results.winner.player')->get()
            ->map(function (ChampionshipAwardCategory $category) use ($participants) {
                $category->candidates = $participants->filter(fn ($participant) => ! $category->goalkeepers_only || $participant->isGoalkeeper())->values();

                return $category;
            });
    }

    /** Encerra a votação (somente após o encerramento esportivo) e audita. */
    public function closeVoting(Championship $championship): int
    {
        BusinessRuleException::when(! $championship->isFinished(), 'A votação só pode ser encerrada após o encerramento esportivo.');

        $closed = $this->endVoting($championship);
        $this->audit->record($championship->id, 'awards.voting.ended', null, ['categories_closed' => $closed]);

        return $closed;
    }

    public function endVoting(Championship $championship): int
    {
        return $championship->awardCategories()
            ->available()
            ->where('type', 'vote')
            ->where('published', false)
            ->update(['voting_open' => false]);
    }

    /**
     * Publica todas as categorias ativas: estatísticas premiam o líder do
     * campeonato (Garçom = assistências, demais = gols); votações consolidam os votos.
     */
    public function publish(Championship $championship): Collection
    {
        BusinessRuleException::when(! $championship->isFinished(), 'A votação só pode ser publicada após o encerramento esportivo.');
        BusinessRuleException::when(
            $championship->awardCategories()->available()->where('type', 'vote')->where('published', false)->where('voting_open', true)->exists(),
            'Encerre a votação antes de publicar os resultados.',
        );

        $stats = collect($this->statistics->calculate($championship));
        foreach ($championship->awardCategories()->available()->where('type', 'statistic')->get() as $category) {
            $field = str_contains($category->name, 'Garçom') ? 'assists' : 'goals';
            $leader = $stats->sortByDesc($field)->first();
            if ($leader) {
                ChampionshipAwardResult::updateOrCreate(
                    [
                        'championship_award_category_id' => $category->id,
                        'winner_id' => $championship->players()->where('player_id', $leader['player']['id'])->value('id'),
                    ],
                    ['votes' => 0, 'percentage' => 100],
                );
            }
            $category->update(['published' => true]);
        }

        $championship->awardCategories()->available()->where('type', 'vote')->each(function (ChampionshipAwardCategory $category) {
            $this->consolidate($category);
            $category->update(['published' => true]);
        });

        return $championship->awardCategories()->available()->with('results')->get();
    }

    public function consolidate(ChampionshipAwardCategory $category): void
    {
        $total = $category->votes()->count();
        if (! $total) {
            return;
        }

        $category->votes()
            ->selectRaw('candidate_id, COUNT(*) as votes')
            ->groupBy('candidate_id')
            ->get()
            ->each(function ($row) use ($category, $total) {
                ChampionshipAwardResult::updateOrCreate(
                    ['championship_award_category_id' => $category->id, 'winner_id' => $row->candidate_id],
                    ['votes' => $row->votes, 'percentage' => round($row->votes / $total * 100, 2)],
                );
            });
    }
}
