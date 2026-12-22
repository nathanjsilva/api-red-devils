<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class CastVoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'candidate_id' => 'required|integer|exists:championship_players,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'candidate_id.required' => 'Selecione um candidato.',
            'candidate_id.*' => 'Candidato não encontrado.',
        ];
    }
}
