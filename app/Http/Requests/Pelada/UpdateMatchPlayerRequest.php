<?php

namespace App\Http\Requests\Pelada;

use App\Models\MatchPlayer;
use App\Models\Pelada;
use App\Models\Player;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Usado por `PUT /admin/match-players/{matchPlayer}` e pelo upsert
 * `PUT /admin/peladas/{pelada}/players/{player}/statistics`.
 */
class UpdateMatchPlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'player_id' => 'sometimes|exists:players,id',
            'pelada_id' => 'sometimes|exists:peladas,id',
            'goals' => 'nullable|integer|min:0',
            'assists' => 'nullable|integer|min:0',
            'result' => 'sometimes|in:win,loss,draw',
            'goals_conceded' => 'nullable|integer|min:0',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return MatchPlayerMessages::all();
    }

    /** Dados de estatística, sem as chaves do registro (usado no upsert). */
    public function statistics(): array
    {
        return collect($this->validated())->except(['player_id', 'pelada_id'])->all();
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            // Goleiro não pode ficar sem gols sofridos: só aceita null se já houver valor salvo.
            if (! $this->has('goals_conceded') || $this->goals_conceded !== null) {
                return;
            }

            [$player, $existing] = $this->resolvePlayerAndRecord();

            if ($player?->isGoalkeeper() && $existing?->goals_conceded === null) {
                $validator->errors()->add('goals_conceded', MatchPlayerMessages::GOALKEEPER_CONCEDED);
            }
        }];
    }

    /** @return array{0: ?Player, 1: ?MatchPlayer} */
    private function resolvePlayerAndRecord(): array
    {
        $routeRecord = $this->route('matchPlayer');
        $playerId = $this->input('player_id') ?? $this->routeKey('player') ?? $routeRecord?->player_id;
        $peladaId = $this->input('pelada_id') ?? $this->routeKey('pelada') ?? $routeRecord?->pelada_id;

        $existing = ($this->has('player_id') || $this->route('player'))
            ? MatchPlayer::where('player_id', $playerId)->where('pelada_id', $peladaId)->first()
            : $routeRecord;

        return [Player::find($playerId), $existing];
    }

    private function routeKey(string $parameter): mixed
    {
        $value = $this->route($parameter);

        return $value instanceof Player || $value instanceof Pelada ? $value->getKey() : $value;
    }
}
