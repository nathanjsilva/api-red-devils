<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Cabeçalho da pelada embutido em respostas de times e estatísticas. */
class PeladaSummaryResource extends JsonResource
{
    private bool $withConfiguration = false;

    /** Inclui quantidade de times, jogadores por time e goleiros. */
    public function withConfiguration(): static
    {
        $this->withConfiguration = true;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date,
            'location' => $this->location,
            ...($this->withConfiguration ? [
                'qtd_times' => $this->qtd_times,
                'qtd_jogadores_por_time' => $this->qtd_jogadores_por_time,
                'qtd_goleiros' => $this->qtd_goleiros,
            ] : []),
        ];
    }
}
