<?php

namespace App\Http\Controllers;

use App\Http\Resources\PeladaSummaryResource;
use App\Models\Pelada;
use App\Services\Pelada\PeladaLineupService;
use Illuminate\Http\JsonResponse;

class TeamController extends Controller
{
    public function __construct(private readonly PeladaLineupService $lineup) {}

    public function getTeamFields(Pelada $pelada): JsonResponse
    {
        return response()->json([
            'pelada' => (new PeladaSummaryResource($pelada))->withConfiguration(),
            'team_fields' => $this->lineup->teamFields($pelada),
        ]);
    }

    public function getPeladaPlayers(Pelada $pelada): JsonResponse
    {
        return response()->json([
            'pelada' => new PeladaSummaryResource($pelada),
            'players' => $this->lineup->availablePlayers($pelada),
        ]);
    }

    public function getPeladaTeams(Pelada $pelada): JsonResponse
    {
        return response()->json([
            'pelada' => new PeladaSummaryResource($pelada),
            'teams' => $this->lineup->teams($pelada),
            'goal_positions' => $this->lineup->goalPositions($pelada),
        ]);
    }

    public function getPeladaPlayersWithStatistics(Pelada $pelada): JsonResponse
    {
        return response()->json([
            'pelada' => (new PeladaSummaryResource($pelada))->withConfiguration(),
            ...$this->lineup->lineupWithStatistics($pelada),
        ]);
    }
}
