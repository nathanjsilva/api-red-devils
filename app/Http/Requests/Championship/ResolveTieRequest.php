<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class ResolveTieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'team_a_id' => 'required|exists:championship_teams,id',
            'team_b_id' => 'required|exists:championship_teams,id',
            'winner_id' => 'required|exists:championship_teams,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => 'Informe as equipes e o vencedor do desempate.',
            '*.exists' => 'Equipe não encontrada.',
        ];
    }
}
