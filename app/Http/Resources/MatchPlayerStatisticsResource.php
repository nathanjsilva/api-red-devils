<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Estatísticas de um jogador em uma pelada. */
class MatchPlayerStatisticsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'goals' => $this->goals,
            'assists' => $this->assists,
            'goals_conceded' => $this->goals_conceded,
            'result' => $this->result,
            'goal_participation' => $this->goals + $this->assists,
        ];
    }
}
