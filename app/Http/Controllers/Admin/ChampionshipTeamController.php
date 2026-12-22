<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Championship\UpdateTeamRequest;
use App\Http\Requests\Championship\UploadCrestRequest;
use App\Models\ChampionshipTeam;
use App\Services\Championship\ChampionshipTeamService;

/** Nome e brasão das equipes do campeonato. */
class ChampionshipTeamController extends Controller
{
    public function __construct(private readonly ChampionshipTeamService $teams) {}

    public function update(UpdateTeamRequest $request, ChampionshipTeam $team): ChampionshipTeam
    {
        return $this->teams->rename($team, $request->validated('name'));
    }

    public function uploadCrest(UploadCrestRequest $request, ChampionshipTeam $team): ChampionshipTeam
    {
        return $this->teams->replaceCrest($team, $request->file('crest'));
    }

    public function removeCrest(ChampionshipTeam $team): ChampionshipTeam
    {
        return $this->teams->removeCrest($team);
    }
}
