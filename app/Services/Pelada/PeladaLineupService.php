<?php

namespace App\Services\Pelada;

use App\Http\Resources\GoalPositionResource;
use App\Http\Resources\MatchPlayerStatisticsResource;
use App\Http\Resources\PlayerSummaryResource;
use App\Models\GoalPosition;
use App\Models\MatchPlayer;
use App\Models\Pelada;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Leitura das escalações de uma pelada: times, posições de gol, jogadores
 * disponíveis e escalação com estatísticas.
 */
class PeladaLineupService
{
    /** Campos de time usados no formulário de organização. */
    public function teamFields(Pelada $pelada): array
    {
        return collect(range(1, $pelada->qtd_times))->map(fn (int $number) => [
            'field_name' => "time_{$number}",
            'label' => "Time {$number}",
            'team_number' => $number,
        ])->all();
    }

    /** Jogadores ainda sem estatística registrada na pelada. */
    public function availablePlayers(Pelada $pelada): Collection
    {
        $registeredIds = MatchPlayer::where('pelada_id', $pelada->id)->pluck('player_id');

        return Player::whereNotIn('id', $registeredIds)->get()->map(fn (Player $player) => [
            'id' => $player->id,
            'name' => $player->name,
            'nickname' => $player->nickname,
            'position' => $player->position,
            'is_goalkeeper' => $player->isGoalkeeper(),
        ]);
    }

    public function teams(Pelada $pelada): Collection
    {
        return Team::where('pelada_id', $pelada->id)->with('players')->get()
            ->map(fn (Team $team) => $this->formatTeam($team));
    }

    public function formatTeam(Team $team): array
    {
        return [
            'id' => $team->id,
            'name' => $team->name,
            'players' => PlayerSummaryResource::collection($team->players),
        ];
    }

    public function goalPositions(Pelada $pelada): Collection
    {
        return $this->goalPositionQuery($pelada)->get()
            ->map(fn (GoalPosition $position) => new GoalPositionResource($position));
    }

    /**
     * Escalação com estatísticas. Sem times organizados, devolve a lista plana
     * de jogadores com o time em que estiverem vinculados.
     */
    public function lineupWithStatistics(Pelada $pelada): array
    {
        $matchPlayers = MatchPlayer::where('pelada_id', $pelada->id)->with('player')->get()->keyBy('player_id');
        $teams = Team::where('pelada_id', $pelada->id)->with('players')->get();
        $statistics = fn (?MatchPlayer $matchPlayer) => $matchPlayer ? new MatchPlayerStatisticsResource($matchPlayer) : null;

        if ($teams->isEmpty()) {
            $teamsByPlayer = $this->teamByPlayer($pelada, $matchPlayers->keys()->all());

            return [
                'teams' => [],
                'goal_positions' => [],
                'players' => $matchPlayers->map(function (MatchPlayer $matchPlayer) use ($teamsByPlayer, $statistics) {
                    $team = $teamsByPlayer->get($matchPlayer->player->id);

                    return [
                        ...(new PlayerSummaryResource($matchPlayer->player))->resolve(),
                        'statistics' => $statistics($matchPlayer),
                        'team' => $team ? ['id' => $team->team_id, 'name' => $team->team_name] : null,
                    ];
                })->values(),
            ];
        }

        return [
            'teams' => $teams->map(fn (Team $team) => [
                'id' => $team->id,
                'name' => $team->name,
                'players' => $team->players->map(fn (Player $player) => [
                    ...(new PlayerSummaryResource($player))->resolve(),
                    'statistics' => $statistics($matchPlayers->get($player->id)),
                ]),
            ]),
            'goal_positions' => $this->goalPositionQuery($pelada)->get()->map(function (GoalPosition $position) use ($matchPlayers, $statistics) {
                $goalkeeper = $position->goleiro;

                return [
                    'numero' => $position->numero,
                    'id' => $goalkeeper?->id,
                    'name' => $goalkeeper?->name,
                    'nickname' => $goalkeeper?->nickname,
                    'position' => $goalkeeper?->position,
                    'statistics' => $statistics($goalkeeper ? $matchPlayers->get($goalkeeper->id) : null),
                ];
            })->values(),
        ];
    }

    private function goalPositionQuery(Pelada $pelada)
    {
        return GoalPosition::where('pelada_id', $pelada->id)->with('goleiro')->orderBy('numero');
    }

    /**
     * Time de cada jogador, priorizando vínculos desta pelada.
     *
     * @param  array<int, int>  $playerIds
     */
    private function teamByPlayer(Pelada $pelada, array $playerIds): Collection
    {
        $teamByPlayer = collect();

        DB::table('team_players')
            ->leftJoin('teams', 'team_players.team_id', '=', 'teams.id')
            ->whereIn('team_players.player_id', $playerIds)
            ->select('team_players.player_id', 'team_players.team_id', 'teams.name as team_name', 'teams.pelada_id')
            ->get()
            ->each(function ($row) use ($teamByPlayer, $pelada) {
                if (! $teamByPlayer->has($row->player_id) || $row->pelada_id == $pelada->id) {
                    $teamByPlayer->put($row->player_id, (object) [
                        'team_id' => $row->team_id,
                        'team_name' => $row->team_name ?? ($row->team_id ? "Time {$row->team_id}" : null),
                    ]);
                }
            });

        return $teamByPlayer;
    }
}
