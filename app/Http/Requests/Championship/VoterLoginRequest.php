<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class VoterLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'championship_player_id' => 'required|integer',
            'pin' => 'required|digits:6',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'championship_player_id.*' => 'Selecione o jogador.',
            'pin.required' => 'Informe o PIN.',
            'pin.digits' => 'O PIN deve ter 6 dígitos.',
        ];
    }
}
