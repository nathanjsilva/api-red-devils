<?php

namespace App\Http\Requests\Championship;

use App\DTOs\Championship\MatchResultData;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'home_score' => 'required|integer|min:0',
            'away_score' => 'required|integer|min:0',
            'home_penalty_score' => 'nullable|integer|min:0',
            'away_penalty_score' => 'nullable|integer|min:0',
            'status' => 'required|in:finished,cancelled',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => 'Informe o placar e o status da partida.',
            '*.integer' => 'Os placares devem ser números inteiros.',
            '*.min' => 'Os placares não podem ser negativos.',
            'status.in' => 'O status deve ser finished ou cancelled.',
        ];
    }

    public function toDto(): MatchResultData
    {
        return MatchResultData::fromArray($this->validated());
    }
}
