<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class LinkUserPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'player_id' => 'nullable|exists:players,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'player_id.exists' => 'Jogador não encontrado.',
        ];
    }
}
