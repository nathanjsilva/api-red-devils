<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Posição de gol (quando `qtd_goleiros < qtd_times`) e o goleiro que a defende. */
class GoalPositionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'numero' => $this->numero,
            'goleiro' => $this->goleiro ? new PlayerSummaryResource($this->goleiro) : null,
        ];
    }
}
