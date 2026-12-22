<?php

namespace App\Http\Controllers;

use App\Enums\Division;
use App\Http\Resources\PeladaResource;
use App\Models\Pelada;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeladaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PeladaResource::collection(
            $this->queryForDivision($request)->orderBy('date', 'desc')->paginate($this->perPage($request))
        );
    }

    public function show(Pelada $pelada): PeladaResource
    {
        return new PeladaResource($pelada->load('matchPlayers'));
    }

    public function byDate(Request $request, string $date): AnonymousResourceCollection|JsonResponse
    {
        $peladas = $this->queryForDivision($request)->whereDate('date', $date)->get();

        if ($peladas->isEmpty()) {
            return $this->errorResponse('Nenhuma pelada encontrada para esta data.', 404);
        }

        return PeladaResource::collection($peladas);
    }

    /** `division` opcional (quinta|sabado); valor inválido é ignorado. */
    private function queryForDivision(Request $request): Builder
    {
        return Pelada::with('matchPlayers')
            ->when(Division::fromQuery($request->query('division')), fn (Builder $query, Division $division) => $query->where('division', $division->value));
    }
}
