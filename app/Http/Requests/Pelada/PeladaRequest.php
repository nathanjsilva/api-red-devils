<?php

namespace App\Http\Requests\Pelada;

use App\Enums\Division;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Base de criação/edição de pelada: mesmas regras, `required` no store e
 * `sometimes` no update. Valida que a data cai no dia da semana da divisão.
 */
abstract class PeladaRequest extends FormRequest
{
    abstract protected function presence(): string;

    /** Data e divisão efetivas (no update, completadas com o valor persistido). */
    abstract protected function effectiveDateAndDivision(): array;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $presence = $this->presence();

        return [
            'date' => [$presence, 'date'],
            'division' => [$presence, Rule::enum(Division::class)],
            'location' => [$presence, 'string', 'max:255'],
            'qtd_times' => [$presence, 'integer', 'min:2', 'max:10'],
            'qtd_jogadores_por_time' => [$presence, 'integer', 'min:5', 'max:15'],
            'qtd_goleiros' => [$presence, 'integer', 'min:2', 'max:10'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date.required' => 'A data é obrigatória.',
            'date.date' => 'A data deve ter um formato válido.',
            'division.required' => 'A divisão é obrigatória.',
            'division.enum' => 'Divisão deve ser: quinta ou sabado.',
            'location.required' => 'O local é obrigatório.',
            'qtd_times.required' => 'A quantidade de times é obrigatória.',
            'qtd_times.min' => 'Deve ter pelo menos 2 times.',
            'qtd_times.max' => 'Máximo de 10 times.',
            'qtd_jogadores_por_time.required' => 'A quantidade de jogadores de linha por time é obrigatória.',
            'qtd_jogadores_por_time.min' => 'Mínimo de 5 jogadores de linha por time.',
            'qtd_jogadores_por_time.max' => 'Máximo de 15 jogadores de linha por time.',
            'qtd_goleiros.required' => 'A quantidade de goleiros é obrigatória.',
            'qtd_goleiros.min' => 'Mínimo de 2 goleiros.',
            'qtd_goleiros.max' => 'Máximo de 10 goleiros.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['date', 'division'])) {
                return;
            }

            [$date, $division] = $this->effectiveDateAndDivision();
            $division = $division instanceof Division ? $division : Division::tryFrom((string) $division);

            if ($date && $division && ! $division->matchesDate((string) $date)) {
                $validator->errors()->add('division', 'A data informada não corresponde ao dia da semana da divisão "'.$division->value.'".');
            }
        }];
    }
}
