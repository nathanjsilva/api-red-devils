<?php

namespace App\Http\Requests\Pelada;

use Illuminate\Foundation\Http\FormRequest;

class OrganizeTeamsAutomaticRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        $pelada = $this->route('pelada');
        $minimumPlayers = $pelada->qtd_times * $pelada->qtd_jogadores_por_time + $pelada->qtd_goleiros;

        return [
            'player_ids' => 'required|array|min:'.$minimumPlayers,
            'player_ids.*' => 'exists:players,id',
        ];
    }
}
