<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMatchEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'minute' => 'nullable|integer|min:0|max:150',
            'own_goal' => 'boolean',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'minute.*' => 'O minuto deve estar entre 0 e 150.',
            'own_goal.boolean' => 'Gol contra deve ser verdadeiro ou falso.',
        ];
    }
}
