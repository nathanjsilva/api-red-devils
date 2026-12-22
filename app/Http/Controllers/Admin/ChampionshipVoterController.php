<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Championship\RelinkVoterRequest;
use App\Http\Requests\Championship\ResetVoterPinRequest;
use App\Models\Championship;
use App\Models\ChampionshipVoter;
use App\Services\Championship\ChampionshipVoterService;
use App\Services\Championship\ChampionshipVotingService;
use Illuminate\Http\JsonResponse;

/** Gestão administrativa dos cadastros de votação por PIN. */
class ChampionshipVoterController extends Controller
{
    public function __construct(private readonly ChampionshipVoterService $voters) {}

    public function index(Championship $championship, ChampionshipVotingService $voting): JsonResponse
    {
        $voters = $championship->voters()
            ->with(['championshipPlayer.player', 'votes.category'])
            ->orderBy('id')
            ->get()
            ->map(fn (ChampionshipVoter $voter) => [
                ...$this->summary($voter),
                'categories_voted' => $voting->votedCategories($championship, $voter),
            ]);

        return response()->json($voters);
    }

    public function updatePlayer(RelinkVoterRequest $request, ChampionshipVoter $voter): JsonResponse
    {
        $voter = $this->voters->relink($voter, (int) $request->validated('championship_player_id'));

        return response()->json($this->summary($voter));
    }

    public function resetPin(ResetVoterPinRequest $request, ChampionshipVoter $voter): JsonResponse
    {
        $this->voters->resetPin($voter, $request->validated('pin'));

        return response()->json(['message' => 'PIN redefinido. O votante deverá se identificar novamente.']);
    }

    private function summary(ChampionshipVoter $voter): array
    {
        return [
            'id' => $voter->id,
            'championship_player_id' => $voter->championship_player_id,
            'player' => [
                'id' => $voter->championshipPlayer?->player?->id,
                'name' => $voter->championshipPlayer?->player?->name,
                'nickname' => $voter->championshipPlayer?->player?->nickname,
            ],
        ];
    }
}
