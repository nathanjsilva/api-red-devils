<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelada\StorePeladaRequest;
use App\Http\Requests\Pelada\UpdatePeladaRequest;
use App\Http\Resources\PeladaResource;
use App\Models\Pelada;
use Illuminate\Http\JsonResponse;

class PeladaController extends Controller
{
    public function store(StorePeladaRequest $request): PeladaResource
    {
        return new PeladaResource(Pelada::create($request->validated()));
    }

    public function update(UpdatePeladaRequest $request, Pelada $pelada): PeladaResource
    {
        $pelada->update($request->validated());

        return new PeladaResource($pelada);
    }

    public function destroy(Pelada $pelada): JsonResponse
    {
        $pelada->delete();

        return response()->json(['message' => 'Pelada deletada com sucesso.']);
    }
}
