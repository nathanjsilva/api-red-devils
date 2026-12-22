<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Championship\AssignTeamsRequest;
use App\Http\Requests\Championship\RegisterPlayerRequest;
use App\Models\Championship;
use App\Models\ChampionshipPlayer;
use App\Services\Championship\ChampionshipRegistrationService;

/** Inscrições de jogadores e formação das equipes. */
class ChampionshipRegistrationController extends Controller
{
    public function __construct(private readonly ChampionshipRegistrationService $registrations) {}

    public function registerPlayer(RegisterPlayerRequest $request, Championship $championship): ChampionshipPlayer
    {
        return $this->registrations->register($championship, $request->toDto());
    }

    public function assignPlayers(AssignTeamsRequest $request, Championship $championship): array
    {
        $this->registrations->assignTeams($championship, $request->validated('assignments'));

        return ['message' => 'Equipes formadas com sucesso.'];
    }
}
