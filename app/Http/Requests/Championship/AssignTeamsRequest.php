<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class AssignTeamsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'assignments' => 'required|array|size:5',
            'assignments.*.team_id' => 'required|exists:championship_teams,id',
            'assignments.*.championship_player_ids' => 'required|array|size:5',
            'assignments.*.championship_player_ids.*' => 'exists:championship_players,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'assignments.size' => 'Informe a formação das cinco equipes.',
            'assignments.*.team_id.exists' => 'Equipe não encontrada.',
            'assignments.*.championship_player_ids.size' => 'Cada equipe precisa de cinco jogadores de linha.',
            'assignments.*.championship_player_ids.*.exists' => 'Participante não encontrado.',
        ];
    }
}
