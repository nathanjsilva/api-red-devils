<?php

namespace App\Http\Controllers;

use App\Http\Requests\Championship\CastVoteRequest;
use App\Http\Requests\Championship\RegisterVoterRequest;
use App\Http\Requests\Championship\VoterLoginRequest;
use App\Models\Championship;
use App\Models\ChampionshipAwardCategory;
use App\Models\ChampionshipPlayer;
use App\Models\ChampionshipVoter;
use App\Services\Championship\ChampionshipVoterService;
use App\Services\Championship\ChampionshipVotingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Votação pública por PIN (sessão no header `X-Championship-Voter-Session`). */
class ChampionshipVoterController extends Controller
{
    private const SESSION_HEADER = 'X-Championship-Voter-Session';

    public function __construct(
        private readonly ChampionshipVoterService $voters,
        private readonly ChampionshipVotingService $voting,
    ) {}

    public function players(Championship $championship): JsonResponse
    {
        $players = $championship->players()
            ->with('player:id,name,nickname')
            ->orderBy('id')
            ->get(['id', 'championship_id', 'player_id', 'player_type'])
            ->map(fn (ChampionshipPlayer $participant) => [
                'id' => $participant->id,
                'name' => $participant->player?->name,
                'nickname' => $participant->player?->nickname,
                'player_type' => $participant->player_type,
            ]);

        return response()->json($players);
    }

    public function register(RegisterVoterRequest $request, Championship $championship): JsonResponse
    {
        [$voter, $token] = $this->voters->register($championship, (int) $request->validated('championship_player_id'), $request->validated('pin'));

        return response()->json(['token' => $token, 'voter' => $this->summary($voter)], 201);
    }

    public function login(VoterLoginRequest $request, Championship $championship): JsonResponse
    {
        [$voter, $token] = $this->voters->login(
            $championship,
            (int) $request->validated('championship_player_id'),
            $request->validated('pin'),
            (string) $request->ip(),
        );

        return response()->json(['token' => $token, 'voter' => $this->summary($voter)]);
    }

    public function status(Request $request, Championship $championship): JsonResponse
    {
        [$voter] = $this->authenticate($request, $championship->id);

        return response()->json([
            'voter' => $this->summary($voter),
            'categories' => $this->voting->ballot($championship, $voter),
        ]);
    }

    public function logout(Request $request, Championship $championship): JsonResponse
    {
        [$voter] = $this->authenticate($request, $championship->id);
        $this->voters->logout($voter);

        return response()->json(['message' => 'Sessão de votação encerrada.']);
    }

    public function vote(CastVoteRequest $request, ChampionshipAwardCategory $category): JsonResponse
    {
        [$voter, $tokenHash] = $this->authenticate($request, $category->championship_id);
        $vote = $this->voting->castByVoter($voter, $tokenHash, $category, (int) $request->validated('candidate_id'));

        return response()->json($vote, 201);
    }

    /** @return array{0: ChampionshipVoter, 1: string} */
    private function authenticate(Request $request, int $championshipId): array
    {
        return $this->voters->authenticate($championshipId, (string) $request->header(self::SESSION_HEADER, ''));
    }

    private function summary(ChampionshipVoter $voter): array
    {
        return [
            'championship_player_id' => $voter->championship_player_id,
            'player' => [
                'name' => $voter->championshipPlayer?->player?->name,
                'nickname' => $voter->championshipPlayer?->player?->nickname,
            ],
        ];
    }
}
