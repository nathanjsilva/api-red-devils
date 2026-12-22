<?php

namespace App\Services\Championship;

use App\DTOs\Championship\PlayerRegistrationData;
use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use App\Models\ChampionshipPlayer;
use App\Models\ChampionshipTeam;
use App\Models\Player;
use Illuminate\Support\Facades\DB;

/** Inscrições e formação das equipes (somente em rascunho). */
class ChampionshipRegistrationService
{
    public const MAX_FIELD_PLAYERS = 25;

    public const MAX_GOALKEEPERS = 5;

    public const TEAM_COUNT = 5;

    public function register(Championship $championship, PlayerRegistrationData $data): ChampionshipPlayer
    {
        BusinessRuleException::when(! $championship->isDraft(), 'As inscrições só podem ser alteradas antes do início.');

        $globalPlayer = Player::findOrFail($data->playerId);
        BusinessRuleException::when($data->isGoalkeeper() !== $globalPlayer->isGoalkeeper(), 'A posição do jogador não corresponde ao tipo da inscrição.');
        BusinessRuleException::when($championship->players()->where('player_id', $data->playerId)->exists(), 'Jogador já inscrito.');

        $registered = $championship->players()->where('player_type', $data->playerType)->count();
        BusinessRuleException::when(! $data->isGoalkeeper() && $registered >= self::MAX_FIELD_PLAYERS, 'Limite de jogadores de linha atingido.');
        BusinessRuleException::when($data->isGoalkeeper() && $registered >= self::MAX_GOALKEEPERS, 'Limite de goleiros atingido.');

        $team = null;
        if ($data->isGoalkeeper()) {
            $team = $this->goalkeeperTeam($championship, $data->teamId);
        } else {
            $this->assertValidStoneLevel($championship, $data);
        }

        return DB::transaction(function () use ($championship, $data, $team) {
            $participant = $championship->players()->create($data->attributes());
            $team?->players()->attach($participant->id);

            return $participant->load('player');
        });
    }

    /**
     * Substitui a formação de linha das cinco equipes, mantendo os goleiros.
     *
     * @param  array<int, array{team_id: int, championship_player_ids: array<int, int>}>  $assignments
     */
    public function assignTeams(Championship $championship, array $assignments): void
    {
        BusinessRuleException::when(! $championship->isDraft(), 'A formação só pode ser alterada antes do início.');

        DB::transaction(function () use ($championship, $assignments) {
            $teamIds = collect($assignments)->pluck('team_id');
            BusinessRuleException::when(
                $teamIds->unique()->count() !== self::TEAM_COUNT
                    || ChampionshipTeam::where('championship_id', $championship->id)->whereIn('id', $teamIds)->count() !== self::TEAM_COUNT,
                'A formação deve usar exatamente os cinco times do campeonato.',
            );

            $fieldPlayerIds = $championship->players()->where('player_type', 'field')->pluck('id');
            $championship->teams()->each(fn (ChampionshipTeam $team) => $team->players()->detach($fieldPlayerIds));

            $alreadyAssigned = collect();
            foreach ($assignments as $assignment) {
                $ids = collect($assignment['championship_player_ids']);
                $participants = ChampionshipPlayer::whereIn('id', $ids);

                BusinessRuleException::when((clone $participants)->where('championship_id', $championship->id)->count() !== $ids->count(), 'Há participantes de outro campeonato na formação.');
                BusinessRuleException::when($ids->intersect($alreadyAssigned)->isNotEmpty(), 'Um jogador não pode estar em duas equipes.');
                BusinessRuleException::when($ids->count() !== $ids->unique()->count(), 'Jogadores duplicados na equipe.');
                BusinessRuleException::when((clone $participants)->where('player_type', '!=', 'field')->exists(), 'Somente jogadores de linha podem ocupar estas vagas.');

                $stoneGroups = (clone $participants)->pluck('stone_group');
                BusinessRuleException::when($stoneGroups->count() !== $stoneGroups->unique()->count(), 'Cada equipe precisa ter uma Pedra de cada grupo.');

                ChampionshipTeam::findOrFail($assignment['team_id'])->players()->attach($ids);
                $alreadyAssigned = $alreadyAssigned->merge($ids);
            }
        });
    }

    /** Goleiro entra direto em uma equipe do campeonato que ainda não tenha goleiro. */
    private function goalkeeperTeam(Championship $championship, ?int $teamId): ChampionshipTeam
    {
        BusinessRuleException::when(empty($teamId), 'Selecione uma equipe para o goleiro.');

        $team = $championship->teams()->whereKey($teamId)->first();
        BusinessRuleException::when(! $team, 'A equipe selecionada não pertence ao campeonato.');
        BusinessRuleException::when($team->players()->where('player_type', 'goalkeeper')->exists(), 'A equipe já possui um goleiro.');

        return $team;
    }

    /** Classificação x.1..x.5 precisa corresponder à Pedra (x) e ser única no campeonato. */
    private function assertValidStoneLevel(Championship $championship, PlayerRegistrationData $data): void
    {
        $ratingInTenths = (int) round($data->stoneLevel * 10);
        $ratingWithinGroup = $ratingInTenths % 10;
        BusinessRuleException::when(
            intdiv($ratingInTenths, 10) !== $data->stoneGroup || $ratingWithinGroup < 1 || $ratingWithinGroup > 5,
            'A classificação precisa corresponder à Pedra e ficar entre x.1 e x.5.',
        );
        BusinessRuleException::when($championship->players()->where('stone_level', $data->stoneLevel)->exists(), 'Esta classificação já foi usada.');
    }
}
