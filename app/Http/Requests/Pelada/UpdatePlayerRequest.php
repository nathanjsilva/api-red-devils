<?php

namespace App\Http\Requests\Pelada;

use App\Enums\PlayerPosition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'nickname' => ['sometimes', 'string', 'max:255', Rule::unique('players', 'nickname')->ignore($this->route('player'))],
            'position' => ['sometimes', Rule::enum(PlayerPosition::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nickname.unique' => 'Este apelido já está em uso.',
            'position.enum' => 'A posição deve ser "linha" ou "goleiro".',
        ];
    }
}
