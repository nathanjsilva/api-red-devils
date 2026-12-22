<?php

namespace App\Http\Requests\Pelada;

use Illuminate\Foundation\Http\FormRequest;

class OrganizeTeamsManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'team_assignments' => 'required|array',
            'team_assignments.*' => 'required|array',
            'team_assignments.*.team_number' => 'required|integer|min:1|max:'.$this->route('pelada')->qtd_times,
            'team_assignments.*.player_ids' => 'required|array',
            'team_assignments.*.player_ids.*' => 'exists:players,id',
            'goalkeeper_assignments' => 'sometimes|array',
            'goalkeeper_assignments.*.position' => 'required_with:goalkeeper_assignments|integer|min:1',
            'goalkeeper_assignments.*.player_id' => 'required_with:goalkeeper_assignments|exists:players,id',
        ];
    }

    /** @return array<int, array{team_number: int, player_ids: array<int, int>}> */
    public function teamAssignments(): array
    {
        return $this->validated('team_assignments');
    }

    /** @return array<int, array{position: int, player_id: int}> */
    public function goalkeeperAssignments(): array
    {
        return $this->validated('goalkeeper_assignments', []);
    }
}
