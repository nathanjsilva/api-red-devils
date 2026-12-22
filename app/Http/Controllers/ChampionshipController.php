<?php

namespace App\Http\Controllers;

use App\Http\Requests\Championship\CastVoteRequest;
use App\Models\Championship;
use App\Models\ChampionshipAwardCategory;
use App\Models\ChampionshipTeam;
use App\Models\ChampionshipVote;
use App\Services\Championship\ChampionshipAwardService;
use App\Services\Championship\ChampionshipService;
use App\Services\Championship\ChampionshipStatisticsService;
use App\Services\Championship\ChampionshipTeamService;
use App\Services\Championship\ChampionshipVotingService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Leituras públicas do campeonato e voto legado (usuário Sanctum). */
class ChampionshipController extends Controller
{
    public function index(): Collection
    {
        return Championship::withCount(['teams', 'players', 'matches'])->latest()->get();
    }

    public function show(Championship $championship, ChampionshipService $championships): JsonResponse
    {
        return response()->json($championships->overview($championship));
    }

    public function awards(Championship $championship, ChampionshipAwardService $awards): \Illuminate\Support\Collection
    {
        return $awards->categoriesWithCandidates($championship);
    }

    public function statistics(Request $request, Championship $championship, ChampionshipStatisticsService $statistics): \Illuminate\Support\Collection
    {
        return collect($statistics->calculate($championship, $request->query('phase')))->sortByDesc('goal_participations')->values();
    }

    public function rankings(Request $request, Championship $championship, ChampionshipStatisticsService $statistics): array
    {
        return $statistics->rankings($championship, $request->query('phase'));
    }

    public function showCrest(ChampionshipTeam $team, ChampionshipTeamService $teams): StreamedResponse
    {
        abort_unless($teams->crestExists($team), 404);

        return Storage::disk('public')->response($team->crest_path);
    }

    public function vote(CastVoteRequest $request, ChampionshipAwardCategory $category, ChampionshipVotingService $voting): ChampionshipVote
    {
        return $voting->castByUser($request->user(), $category, (int) $request->validated('candidate_id'));
    }
}
