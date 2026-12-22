<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Championship\SetParticipationRequest;
use App\Http\Requests\Championship\StoreMatchEventRequest;
use App\Http\Requests\Championship\UpdateMatchEventRequest;
use App\Http\Requests\Championship\UpdateMatchRequest;
use App\Models\ChampionshipMatch;
use App\Models\ChampionshipMatchEvent;
use App\Models\ChampionshipOdds;
use App\Services\Championship\ChampionshipMatchService;
use App\Services\Championship\ChampionshipOddsService;
use Illuminate\Support\Collection;

/** Súmula: resultado, gols, participações e odds da partida. */
class ChampionshipMatchController extends Controller
{
    public function __construct(private readonly ChampionshipMatchService $matches) {}

    public function update(UpdateMatchRequest $request, ChampionshipMatch $match): ChampionshipMatch
    {
        return $this->matches->recordResult($match, $request->toDto());
    }

    public function addEvent(StoreMatchEventRequest $request, ChampionshipMatch $match): ChampionshipMatchEvent
    {
        return $this->matches->addGoal($match, $request->toDto());
    }

    public function updateEvent(UpdateMatchEventRequest $request, ChampionshipMatchEvent $event): ChampionshipMatchEvent
    {
        return $this->matches->updateGoal($event, $request->validated());
    }

    public function deleteEvent(ChampionshipMatchEvent $event): array
    {
        $this->matches->deleteGoal($event);

        return ['message' => 'Evento removido.'];
    }

    public function setParticipation(SetParticipationRequest $request, ChampionshipMatch $match): Collection
    {
        return $this->matches->setParticipation($match, $request->validated('championship_player_ids'), $request->mvpId());
    }

    public function calculateOdds(ChampionshipMatch $match, ChampionshipOddsService $odds): ChampionshipOdds
    {
        return $odds->calculate($match);
    }
}
