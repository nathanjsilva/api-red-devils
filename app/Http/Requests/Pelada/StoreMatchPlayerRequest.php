<?php

namespace App\Http\Requests\Pelada;

use App\Models\MatchPlayer;
use App\Models\Player;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMatchPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'player_id' => 'required|exists:players,id',
            'pelada_id' => 'required|exists:peladas,id',
            'goals' => 'nullable|integer|min:0',
            'assists' => 'nullable|integer|min:0',
            'result' => 'required|in:win,loss,draw',
            'goals_conceded' => 'nullable|integer|min:0',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return MatchPlayerMessages::all() + [
            'player_id.required' => 'O ID do jogador é obrigatório.',
            'pelada_id.required' => 'O ID da pelada é obrigatório.',
            'result.required' => 'O resultado da partida é obrigatório.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $this->player_id || ! $this->pelada_id) {
                return;
            }

            $alreadyRegistered = MatchPlayer::where('player_id', $this->player_id)
                ->where('pelada_id', $this->pelada_id)
                ->exists();
            if ($alreadyRegistered) {
                $validator->errors()->add('player_id', 'Este jogador já está registrado nesta pelada.');
            }

            if (Player::find($this->player_id)?->isGoalkeeper() && $this->goals_conceded === null) {
                $validator->errors()->add('goals_conceded', MatchPlayerMessages::GOALKEEPER_CONCEDED);
            }
        }];
    }
}
