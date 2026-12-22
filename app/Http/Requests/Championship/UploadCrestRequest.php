<?php

namespace App\Http\Requests\Championship;

use Illuminate\Foundation\Http\FormRequest;

class UploadCrestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'crest' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'crest.required' => 'Envie a imagem do brasão.',
            'crest.image' => 'O brasão deve ser uma imagem.',
            'crest.mimes' => 'O brasão deve ser JPG, PNG ou WEBP.',
            'crest.max' => 'O brasão deve ter no máximo 2 MB.',
        ];
    }
}
