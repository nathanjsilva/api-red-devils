<?php

namespace App\Http\Requests\Statistics;

class ComparePlayersRequest extends StatisticsFilterRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'player_ids' => 'required|array|min:2|max:6',
            'player_ids.*' => 'integer|distinct|exists:players,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'player_ids.required' => 'Informe ao menos dois jogadores para comparar.',
            'player_ids.array' => 'player_ids deve ser uma lista de ids de jogadores.',
            'player_ids.min' => 'Informe ao menos dois jogadores para comparar.',
            'player_ids.max' => 'É possível comparar no máximo 6 jogadores por vez.',
            'player_ids.*.integer' => 'Cada id de jogador deve ser um número inteiro.',
            'player_ids.*.distinct' => 'Não repita o mesmo jogador na comparação.',
            'player_ids.*.exists' => 'Um ou mais jogadores informados não foram encontrados.',
        ];
    }
}
