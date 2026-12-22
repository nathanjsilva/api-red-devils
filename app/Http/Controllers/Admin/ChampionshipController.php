<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Championship\ResolveTieRequest;
use App\Http\Requests\Championship\StoreChampionshipRequest;
use App\Models\Championship;
use App\Models\ChampionshipTieBreaker;
use App\Services\Championship\ChampionshipAwardService;
use App\Services\Championship\ChampionshipFixtureService;
use App\Services\Championship\ChampionshipOddsService;
use App\Services\Championship\ChampionshipPlayoffService;
use App\Services\Championship\ChampionshipService;
use App\Services\Championship\ChampionshipTieBreakerService;
use Illuminate\Support\Collection;

/** Ciclo de vida do campeonato: criação, início, fases, odds e prêmios. */
class ChampionshipController extends Controller
{
    public function store(StoreChampionshipRequest $request, ChampionshipService $championships): Championship
    {
        return $championships->create($request->validated());
    }

    public function start(Championship $championship, ChampionshipService $championships): Championship
    {
        return $championships->start($championship);
    }

    public function generateFixtures(Championship $championship, ChampionshipFixtureService $fixtures): array
    {
        $fixtures->generate($championship);

        return ['message' => 'Confrontos gerados.'];
    }

    public function generatePlayoffs(Championship $championship, ChampionshipPlayoffService $playoffs): array
    {
        $playoffs->generate($championship);

        return ['message' => 'Semifinais geradas.'];
    }

    public function resolveTie(ResolveTieRequest $request, Championship $championship, ChampionshipTieBreakerService $tieBreakers): ChampionshipTieBreaker
    {
        return $tieBreakers->resolve(
            $championship,
            (int) $request->validated('team_a_id'),
            (int) $request->validated('team_b_id'),
            (int) $request->validated('winner_id'),
            $request->user()->id,
        );
    }

    public function calculateChampionshipOdds(Championship $championship, ChampionshipOddsService $odds): array
    {
        return ['calculated_matches' => $odds->calculateUpcoming($championship)];
    }

    public function endVoting(Championship $championship, ChampionshipAwardService $awards): Collection
    {
        $awards->closeVoting($championship);

        return $championship->awardCategories()->available()->with('results.winner.player')->get();
    }

    public function publishAwards(Championship $championship, ChampionshipAwardService $awards): Collection
    {
        return $awards->publish($championship);
    }
}
