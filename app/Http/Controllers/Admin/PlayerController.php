<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelada\StorePlayerRequest;
use App\Http\Requests\Pelada\UpdatePlayerRequest;
use App\Http\Resources\PlayerResource;
use App\Models\Player;
use Illuminate\Http\JsonResponse;

class PlayerController extends Controller
{
    public function store(StorePlayerRequest $request): PlayerResource
    {
        return new PlayerResource(Player::create($request->validated()));
    }

    public function update(UpdatePlayerRequest $request, Player $player): PlayerResource
    {
        $player->update($request->validated());

        return new PlayerResource($player);
    }

    public function destroy(Player $player): JsonResponse
    {
        $player->delete();

        return response()->json(['message' => 'Jogador deletado com sucesso.']);
    }
}
