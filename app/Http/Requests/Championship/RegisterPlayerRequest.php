<?php

namespace App\Http\Requests\Championship;

use App\DTOs\Championship\PlayerRegistrationData;
use Illuminate\Foundation\Http\FormRequest;

class RegisterPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'player_id' => 'required|exists:players,id',
            'player_type' => 'required|in:field,goalkeeper',
            'stone_group' => 'required|integer|min:1|max:5',
            'stone_level' => 'required_if:player_type,field|nullable|numeric|decimal:1|between:1.1,5.5',
            'sport_position' => 'nullable|string|max:30',
            'team_id' => 'nullable|integer|exists:championship_teams,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'player_id.required' => 'Selecione o jogador.',
            'player_id.exists' => 'Jogador não encontrado.',
            'player_type.in' => 'O tipo deve ser field ou goalkeeper.',
            'stone_group.*' => 'A Pedra deve ser um número entre 1 e 5.',
            'stone_level.required_if' => 'Informe a classificação do jogador de linha.',
            'stone_level.*' => 'A classificação deve ter uma casa decimal entre 1.1 e 5.5.',
            'sport_position.max' => 'A posição deve ter no máximo 30 caracteres.',
            'team_id.exists' => 'Equipe não encontrada.',
        ];
    }

    public function toDto(): PlayerRegistrationData
    {
        return PlayerRegistrationData::fromArray($this->validated());
    }
}
