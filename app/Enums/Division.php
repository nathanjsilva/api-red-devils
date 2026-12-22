<?php

namespace App\Enums;

enum Division: string
{
    case Quinta = 'quinta';
    case Sabado = 'sabado';

    /** Dia da semana ISO-8601 (`date('N')`: 1=segunda ... 7=domingo) em que a divisão joga. */
    public function weekday(): int
    {
        return match ($this) {
            self::Quinta => 4,
            self::Sabado => 6,
        };
    }

    public function matchesDate(string $date): bool
    {
        return (int) date('N', strtotime($date)) === $this->weekday();
    }

    /** Converte um valor de query string, ignorando valores inválidos. */
    public static function fromQuery(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }
}
