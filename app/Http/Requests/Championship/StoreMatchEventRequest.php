<?php

namespace App\Http\Requests\Championship;

use App\DTOs\Championship\GoalEventData;
use Illuminate\Foundation\Http\FormRequest;

class StoreMatchEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'scorer_id' => 'nullable|exists:championship_players,id',
            'assist_id' => 'nullable|exists:championship_players,id',
            'team_id' => 'required|exists:championship_teams,id',
            'own_goal' => 'boolean',
            'minute' => 'nullable|integer|min:0|max:150',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'scorer_id.exists' => 'Autor do gol não encontrado.',
            'assist_id.exists' => 'Assistente não encontrado.',
            'team_id.required' => 'Informe a equipe do gol.',
            'team_id.exists' => 'Equipe não encontrada.',
            'minute.*' => 'O minuto deve estar entre 0 e 150.',
        ];
    }

    public function toDto(): GoalEventData
    {
        return GoalEventData::fromArray($this->validated());
    }
}
