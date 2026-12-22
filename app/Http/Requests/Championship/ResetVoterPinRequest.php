<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class ResetVoterPinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pin' => 'required|digits:6|confirmed',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pin.required' => 'Informe o PIN.',
            'pin.digits' => 'O PIN deve ter 6 dígitos.',
            'pin.confirmed' => 'A confirmação do PIN não confere.',
        ];
    }
}
