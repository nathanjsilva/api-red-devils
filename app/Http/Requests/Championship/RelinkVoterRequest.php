<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class RelinkVoterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'championship_player_id' => 'required|integer|exists:championship_players,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'championship_player_id.required' => 'Selecione o jogador.',
            'championship_player_id.*' => 'Jogador não encontrado.',
        ];
    }
}
