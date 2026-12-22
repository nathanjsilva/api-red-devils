<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Championship\LinkUserPlayerRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Vínculo entre usuários (voto legado) e jogadores. */
class ChampionshipUserController extends Controller
{
    public function index(): Collection
    {
        return User::with('player')->orderBy('name')->get(['id', 'name', 'username', 'profile', 'player_id']);
    }

    public function linkPlayer(LinkUserPlayerRequest $request, User $user): User
    {
        $playerId = $request->validated('player_id');
        $user->linkToPlayer($playerId !== null ? (int) $playerId : null);

        return $user->fresh('player');
    }
}
