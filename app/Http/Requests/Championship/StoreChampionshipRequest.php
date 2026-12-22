<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class StoreChampionshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'goalkeeper_rule_enabled' => 'boolean',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome do campeonato é obrigatório.',
            'name.max' => 'O nome deve ter no máximo 100 caracteres.',
            'goalkeeper_rule_enabled.boolean' => 'A regra de goleiro deve ser verdadeira ou falsa.',
        ];
    }
}
