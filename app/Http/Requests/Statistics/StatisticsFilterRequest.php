<?php

namespace App\Http\Requests\Statistics;

use App\Enums\Division;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros tolerantes das estatísticas: valores inválidos são ignorados
 * (não geram 422), preservando o contrato público existente.
 */
class StatisticsFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    /**
     * Filtros de período e divisão (start_date, end_date, year, month, division).
     *
     * @return array<string, string>
     */
    public function filters(): array
    {
        return array_filter([
            'start_date' => $this->query('start_date'),
            'end_date' => $this->query('end_date'),
            'year' => $this->query('year'),
            'month' => $this->query('month'),
            'division' => Division::fromQuery($this->query('division'))?->value,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public function minimumMatchesOverride(): ?int
    {
        return $this->query('minimum_matches') !== null ? max(0, (int) $this->query('minimum_matches')) : null;
    }

    public function limit(?int $default = null): ?int
    {
        return $this->query('limit') !== null ? (int) $this->query('limit') : $default;
    }

    public function groupBy(): string
    {
        $groupBy = $this->query('group_by');

        return in_array($groupBy, ['match', 'month', 'year'], true) ? $groupBy : 'match';
    }

    public function lastMatches(): int
    {
        $lastMatches = (int) $this->query('last_matches', 5);

        return in_array($lastMatches, [5, 10], true) ? $lastMatches : 5;
    }
}
