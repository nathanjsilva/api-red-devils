<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelada\OrganizeTeamsAutomaticRequest;
use App\Http\Requests\Pelada\OrganizeTeamsManualRequest;
use App\Models\Pelada;
use App\Models\Team;
use App\Services\Pelada\PeladaLineupService;
use App\Services\Pelada\TeamOrganizerService;
use Illuminate\Http\JsonResponse;

class TeamController extends Controller
{
    public function __construct(
        private readonly TeamOrganizerService $organizer,
        private readonly PeladaLineupService $lineup,
    ) {}

    /**
     * Organização manual: jogadores de linha por time e, opcionalmente, goleiros
     * (por time quando `qtd_goleiros >= qtd_times`, senão por posição de gol).
     */
    public function organizeManual(OrganizeTeamsManualRequest $request, Pelada $pelada): JsonResponse
    {
        $assignments = $request->teamAssignments();
        $teams = $this->organizer->organizeManual($pelada, $assignments, $request->goalkeeperAssignments());

        return response()->json([
            'message' => 'Times organizados com sucesso.',
            'teams' => $teams->values()->map(fn (Team $team, int $index) => [
                ...$this->lineup->formatTeam($team),
                'team_number' => $assignments[$index]['team_number'],
            ]),
            'goal_positions' => $this->lineup->goalPositions($pelada),
        ]);
    }

    /** Organização automática a partir da lista de quem vai jogar. */
    public function organizeAutomatic(OrganizeTeamsAutomaticRequest $request, Pelada $pelada): JsonResponse
    {
        $teams = $this->organizer->organizeAutomatic($pelada, $request->validated('player_ids'));

        return response()->json([
            'message' => 'Times organizados com sucesso.',
            'teams' => $teams->map(fn (Team $team) => [
                'id' => $team->id,
                'name' => $team->name,
                'players' => $team->players,
            ])->values(),
            'goal_positions' => $this->lineup->goalPositions($pelada),
        ]);
    }
}
