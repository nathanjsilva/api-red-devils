<?php

namespace App\Http\Requests\Pelada;

use App\Enums\PlayerPosition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'nickname' => 'required|string|max:255|unique:players,nickname',
            'position' => ['required', Rule::enum(PlayerPosition::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome é obrigatório.',
            'nickname.required' => 'O apelido é obrigatório.',
            'nickname.unique' => 'Este apelido já está em uso.',
            'position.required' => 'A posição é obrigatória.',
            'position.enum' => 'A posição deve ser "linha" ou "goleiro".',
        ];
    }
}
