<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelada\StoreMatchPlayerRequest;
use App\Http\Requests\Pelada\UpdateMatchPlayerRequest;
use App\Http\Resources\MatchPlayerResource;
use App\Models\MatchPlayer;
use App\Models\Pelada;
use App\Models\Player;
use Illuminate\Http\JsonResponse;

class MatchPlayerController extends Controller
{
    public function store(StoreMatchPlayerRequest $request): MatchPlayerResource
    {
        return new MatchPlayerResource(MatchPlayer::create($request->validated()));
    }

    public function update(UpdateMatchPlayerRequest $request, MatchPlayer $matchPlayer): MatchPlayerResource
    {
        $matchPlayer->update($request->validated());

        return new MatchPlayerResource($matchPlayer->refresh()->load(['player', 'pelada']));
    }

    public function destroy(MatchPlayer $matchPlayer): JsonResponse
    {
        $matchPlayer->delete();

        return response()->json(['message' => 'Registro removido com sucesso.']);
    }

    /** Cria ou atualiza as estatísticas identificando o registro pelo par (pelada, jogador). */
    public function upsertByPlayerAndPelada(UpdateMatchPlayerRequest $request, Pelada $pelada, Player $player): MatchPlayerResource
    {
        $matchPlayer = MatchPlayer::updateOrCreate(
            ['player_id' => $player->id, 'pelada_id' => $pelada->id],
            $request->statistics(),
        );

        return new MatchPlayerResource($matchPlayer->load(['player', 'pelada']));
    }
}
