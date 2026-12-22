<?php

namespace App\Http\Controllers;

use App\Http\Requests\Statistics\ComparePlayersRequest;
use App\Http\Requests\Statistics\StatisticsFilterRequest;
use App\Http\Resources\MatchPlayerStatisticsResource;
use App\Http\Resources\PeladaSummaryResource;
use App\Models\Pelada;
use App\Models\Player;
use App\Services\Pelada\StatisticsService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    public function __construct(private readonly StatisticsService $statistics) {}

    public function playerInPelada(Player $player, Pelada $pelada): JsonResponse
    {
        $matchPlayer = $this->statistics->playerInPelada($player->id, $pelada->id);

        if (! $matchPlayer) {
            return $this->errorResponse('Jogador não participou desta pelada.', 404);
        }

        return response()->json([
            'player' => $player,
            'pelada' => $pelada,
            'statistics' => new MatchPlayerStatisticsResource($matchPlayer),
        ]);
    }

    public function playerTotalStatistics(Player $player): JsonResponse
    {
        return response()->json([
            'player' => $player,
            'total_statistics' => $this->statistics->playerTotalStatistics($player),
        ]);
    }

    public function playersOverview(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $filters['year'] ??= $this->statistics->currentYear();

        return response()->json([
            'reference_year' => $this->statistics->currentYear(),
            'total_peladas_in_year' => $this->statistics->peladaCountForScope($filters),
            'minimum_matches_for_ranking' => $this->statistics->minimumMatchesForScope($filters),
            'players' => $this->statistics->playersOverview($this->perPage($request), $filters),
        ]);
    }

    public function winsRanking(StatisticsFilterRequest $request): JsonResponse
    {
        return $this->minimumMatchesRanking($request, 'winsRankingFull', 'Vitórias');
    }

    public function goalsRanking(StatisticsFilterRequest $request): JsonResponse
    {
        return $this->minimumMatchesRanking($request, 'goalsRankingFull', 'Gols');
    }

    public function assistsRanking(StatisticsFilterRequest $request): JsonResponse
    {
        return $this->minimumMatchesRanking($request, 'assistsRankingFull', 'Assistências');
    }

    public function goalParticipationsRanking(StatisticsFilterRequest $request): JsonResponse
    {
        return $this->minimumMatchesRanking($request, 'goalParticipationsRankingFull', 'Participações em Gols');
    }

    public function winRateRanking(StatisticsFilterRequest $request): JsonResponse
    {
        return $this->minimumMatchesRanking($request, 'winRateRankingFull', 'Aproveitamento');
    }

    public function goalkeepersRanking(StatisticsFilterRequest $request): JsonResponse
    {
        return $this->minimumMatchesRanking($request, 'goalkeepersRankingFull', 'Goleiros (Gols Sofridos)');
    }

    /** Ranking legado (ano corrente, sem filtros). */
    public function goalParticipationRanking(Request $request): JsonResponse
    {
        return response()->json([
            'ranking_type' => 'Participações em Gols',
            'reference_year' => $this->statistics->currentYear(),
            'minimum_matches_for_ranking' => $this->statistics->minimumMatchesForRanking(),
            'ranking' => $this->statistics->goalParticipationRanking($this->perPage($request)),
        ]);
    }

    public function appearancesRanking(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $minimumOverride = $request->minimumMatchesOverride();
        $paginator = $this->statistics->appearancesRankingFull($filters, $this->perPage($request), $minimumOverride);

        return $this->rankingEnvelope($paginator, $filters, $minimumOverride ?? 0, 'Presenças');
    }

    public function topScorerFrequencyRanking(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();

        return $this->rankingEnvelope($this->statistics->topScorerFrequencyRankingFull($filters, $this->perPage($request)), $filters, 0, 'Artilheiro da pelada');
    }

    public function topAssisterFrequencyRanking(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();

        return $this->rankingEnvelope($this->statistics->topAssisterFrequencyRankingFull($filters, $this->perPage($request)), $filters, 0, 'Garçom da pelada');
    }

    public function peladaStatistics(Pelada $pelada): JsonResponse
    {
        return response()->json([
            'pelada' => (new PeladaSummaryResource($pelada))->withConfiguration(),
            'statistics' => $this->statistics->peladaStatistics($pelada),
        ]);
    }

    public function dashboard(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();

        return $this->dataEnvelope($this->statistics->dashboardOverview($filters), $filters);
    }

    public function playerStatistics(StatisticsFilterRequest $request, Player $player): JsonResponse
    {
        $filters = $request->filters();

        return $this->dataEnvelope([
            'player' => [
                'id' => $player->id,
                'name' => $player->name,
                'nickname' => $player->nickname,
                'position' => $player->position,
            ],
            ...$this->statistics->playerStatistics($player, $filters),
        ], $filters);
    }

    public function comparePlayers(ComparePlayersRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $playerIds = $request->validated('player_ids');

        return response()->json([
            'data' => $this->statistics->comparePlayers($playerIds, $filters),
            'meta' => ['filters' => $filters, 'player_ids' => $playerIds],
        ]);
    }

    public function goalkeepers(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $paginator = $this->statistics->goalkeepersOverview($filters, $this->perPage($request));

        return $this->rankingEnvelope($paginator, $filters, $this->statistics->minimumMatchesForScope($filters), 'Goleiros');
    }

    public function goalkeeperStatistics(StatisticsFilterRequest $request, Player $player): JsonResponse
    {
        if (! $player->isGoalkeeper()) {
            return $this->errorResponse('Jogador não é goleiro.', 422);
        }

        $filters = $request->filters();

        return $this->dataEnvelope([
            'player' => ['id' => $player->id, 'name' => $player->name, 'nickname' => $player->nickname],
            ...$this->statistics->goalkeeperStatistics($player, $filters),
        ], $filters);
    }

    public function matchStatistics(Pelada $pelada): JsonResponse
    {
        return response()->json([
            'data' => $this->statistics->matchStatistics($pelada),
            'meta' => ['pelada_id' => $pelada->id, 'date' => $pelada->date, 'division' => $pelada->division],
        ]);
    }

    public function evolution(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $groupBy = $request->groupBy();

        return response()->json([
            'data' => $this->statistics->evolution($groupBy, $filters, $request->limit()),
            'meta' => ['group_by' => $groupBy, 'filters' => $filters],
        ]);
    }

    public function peladasPerMonth(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();

        return response()->json([
            'data' => $this->statistics->peladasPerMonth($filters, $request->limit()),
            'meta' => ['filters' => $filters],
        ]);
    }

    public function recentForm(StatisticsFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $lastMatches = $request->lastMatches();
        $limit = $request->limit(10);

        return response()->json([
            'data' => $this->statistics->recentForm($lastMatches, $filters, $limit, $request->minimumMatchesOverride()),
            'meta' => ['last_matches' => $lastMatches, 'limit' => $limit, 'filters' => $filters],
        ]);
    }

    /** Rankings que aplicam mínimo de partidas (padrão do escopo ou `minimum_matches`). */
    private function minimumMatchesRanking(StatisticsFilterRequest $request, string $method, string $label): JsonResponse
    {
        $filters = $request->filters();
        $minimumOverride = $request->minimumMatchesOverride();
        $paginator = $this->statistics->{$method}($filters, $this->perPage($request), $minimumOverride);

        return $this->rankingEnvelope($paginator, $filters, $this->statistics->minimumMatchesForScope($filters, $minimumOverride), $label);
    }

    private function dataEnvelope(array $data, array $filters): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => ['filters' => $filters, 'generated_at' => now()->toDateTimeString()],
        ]);
    }

    /** Envelope `data`/`meta` dos rankings, com a paginação dentro de `meta`. */
    private function rankingEnvelope(LengthAwarePaginator $paginator, array $filters, int $minimumMatches, string $label): JsonResponse
    {
        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'ranking_type' => $label,
                'filters' => $filters,
                'minimum_matches' => $minimumMatches,
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }
}
