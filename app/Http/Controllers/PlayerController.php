<?php

namespace App\Http\Controllers;

use App\Http\Resources\PlayerResource;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlayerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PlayerResource::collection(Player::orderBy('name')->paginate($this->perPage($request)));
    }

    public function show(Player $player): PlayerResource
    {
        return new PlayerResource($player);
    }
}
