<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class SetParticipationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'championship_player_ids' => 'required|array',
            'championship_player_ids.*' => 'required|integer|distinct|exists:championship_players,id',
            'mvp_id' => 'nullable|exists:championship_players,id',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'championship_player_ids.required' => 'Informe os participantes da partida.',
            'championship_player_ids.*.distinct' => 'Participante repetido.',
            'championship_player_ids.*.exists' => 'Participante não encontrado.',
            'mvp_id.exists' => 'MVP não encontrado.',
        ];
    }

    public function mvpId(): ?int
    {
        $mvpId = $this->validated('mvp_id');

        return $mvpId !== null ? (int) $mvpId : null;
    }
}
