<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use App\Models\ChampionshipAwardCategory;
use App\Models\ChampionshipPlayer;
use App\Models\ChampionshipVote;
use App\Models\ChampionshipVoter;
use App\Models\User;
use App\Support\UniqueConstraint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Regras de voto das categorias de prêmio, compartilhadas pelo voto legado
 * (usuário Sanctum vinculado a jogador) e pelo voto com sessão PIN.
 */
class ChampionshipVotingService
{
    private const ALREADY_VOTED = 'Você já votou nesta categoria.';

    /** Voto legado: usuário autenticado cujo jogador está inscrito no campeonato. */
    public function castByUser(User $user, ChampionshipAwardCategory $category, int $candidateId): ChampionshipVote
    {
        BusinessRuleException::when(! $user->player_id, 'Sua conta ainda não está vinculada a um jogador.', 403);

        try {
            return DB::transaction(function () use ($user, $category, $candidateId) {
                $participant = ChampionshipPlayer::query()
                    ->where('championship_id', $category->championship_id)
                    ->where('player_id', $user->player_id)
                    ->lockForUpdate()
                    ->first();
                BusinessRuleException::when(! $participant, 'Você não está inscrito neste campeonato.', 403);

                [$category, $candidate] = $this->lockOpenCategoryAndCandidate($category, $candidateId, $participant->id);
                BusinessRuleException::when($this->hasVoted($category, $participant->id, $participant->player_id), self::ALREADY_VOTED);

                return ChampionshipVote::create([
                    'championship_award_category_id' => $category->id,
                    'voter_id' => $user->id,
                    'championship_voter_id' => null,
                    'voter_championship_player_id' => $participant->id,
                    'candidate_id' => $candidate->id,
                ]);
            });
        } catch (Throwable $exception) {
            throw UniqueConstraint::violated($exception) ? new BusinessRuleException(self::ALREADY_VOTED) : $exception;
        }
    }

    /** Voto com sessão PIN; a sessão é revalidada sob lock. */
    public function castByVoter(ChampionshipVoter $voter, string $sessionTokenHash, ChampionshipAwardCategory $category, int $candidateId): ChampionshipVote
    {
        try {
            return DB::transaction(function () use ($voter, $sessionTokenHash, $category, $candidateId) {
                $voter = ChampionshipVoter::query()->whereKey($voter->id)->lockForUpdate()->firstOrFail();
                BusinessRuleException::when(
                    $voter->session_token_hash !== $sessionTokenHash || ! $voter->hasActiveSession(),
                    'A sessão de votação expirou. Identifique-se novamente.',
                    401,
                );

                $participant = $voter->championshipPlayer;
                [$category, $candidate] = $this->lockOpenCategoryAndCandidate($category, $candidateId, $participant->id);
                BusinessRuleException::when($this->hasVoted($category, $participant->id, $participant->player_id, $voter->id), self::ALREADY_VOTED);

                return ChampionshipVote::create([
                    'championship_award_category_id' => $category->id,
                    'voter_id' => null,
                    'championship_voter_id' => $voter->id,
                    'voter_championship_player_id' => $participant->id,
                    'candidate_id' => $candidate->id,
                ]);
            });
        } catch (Throwable $exception) {
            if (UniqueConstraint::violated($exception)) {
                throw ValidationException::withMessages(['candidate_id' => self::ALREADY_VOTED]);
            }

            throw $exception;
        }
    }

    /** Situação de voto do votante em cada categoria ativa. */
    public function ballot(Championship $championship, ChampionshipVoter $voter): Collection
    {
        $globalPlayerId = $voter->championshipPlayer?->player_id;

        return $championship->awardCategories()->available()->orderBy('id')->get()
            ->map(fn (ChampionshipAwardCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type,
                'voting_open' => $category->voting_open,
                'published' => $category->published,
                'has_voted' => $this->hasVoted($category, $voter->championship_player_id, $globalPlayerId, $voter->id),
            ]);
    }

    /** Categorias ativas em que o votante já votou (por PIN ou pela conta legada). */
    public function votedCategories(Championship $championship, ChampionshipVoter $voter): Collection
    {
        $legacyCategories = ChampionshipVote::query()
            ->whereIn('voter_id', $this->legacyVoterIds($voter->championshipPlayer?->player_id))
            ->whereHas('category', fn ($query) => $query->available()->where('championship_id', $championship->id))
            ->with('category')
            ->get()
            ->pluck('category');

        return $voter->votes->pluck('category')
            ->merge($legacyCategories)
            ->filter(fn ($category) => $category && $category->isAvailable())
            ->unique('id')
            ->values()
            ->map(fn (ChampionshipAwardCategory $category) => ['id' => $category->id, 'name' => $category->name]);
    }

    /**
     * Bloqueia categoria e campeonato e valida a elegibilidade do candidato.
     *
     * @return array{0: ChampionshipAwardCategory, 1: ChampionshipPlayer}
     */
    private function lockOpenCategoryAndCandidate(ChampionshipAwardCategory $category, int $candidateId, int $voterParticipantId): array
    {
        $category = ChampionshipAwardCategory::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();
        BusinessRuleException::when(! $category->acceptsVotes(), 'Esta categoria não está recebendo votos.');

        $championship = Championship::query()->whereKey($category->championship_id)->lockForUpdate()->firstOrFail();
        BusinessRuleException::when(! $championship->isFinished(), 'A votação só será liberada após o encerramento do campeonato.');

        $candidate = ChampionshipPlayer::query()
            ->whereKey($candidateId)
            ->where('championship_id', $category->championship_id)
            ->firstOrFail();
        BusinessRuleException::when($candidate->id === $voterParticipantId, 'Você não pode votar em si mesmo.');
        BusinessRuleException::when($category->goalkeepers_only && ! $candidate->isGoalkeeper(), 'Candidato inelegível para esta categoria.');
        BusinessRuleException::when($category->isDefenderOnly() && ! $candidate->isDefender(), 'Este candidato não está elegível para Xerifão.');

        return [$category, $candidate];
    }

    /** Voto já registrado pelo participante, pela sessão PIN ou por contas legadas do mesmo jogador. */
    private function hasVoted(ChampionshipAwardCategory $category, int $participantId, ?int $globalPlayerId, ?int $voterId = null): bool
    {
        return $category->votes()->where(function (Builder $query) use ($participantId, $globalPlayerId, $voterId) {
            $query->where('voter_championship_player_id', $participantId)
                ->orWhereIn('voter_id', $this->legacyVoterIds($globalPlayerId))
                ->when($voterId, fn (Builder $query) => $query->orWhere('championship_voter_id', $voterId));
        })->exists();
    }

    /** Subconsulta dos usuários (voto legado) vinculados ao jogador global. */
    private function legacyVoterIds(?int $globalPlayerId)
    {
        return DB::table('users')
            ->when($globalPlayerId, fn ($query) => $query->where('player_id', $globalPlayerId), fn ($query) => $query->whereRaw('1 = 0'))
            ->select('id');
    }
}
