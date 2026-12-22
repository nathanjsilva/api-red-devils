<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Throwable;

final class UniqueConstraint
{
    /** Indica se a exceção é violação de índice único (MySQL 23000 / PostgreSQL 23505). */
    public static function violated(Throwable $exception): bool
    {
        return $exception instanceof QueryException
            && in_array((string) $exception->getCode(), ['23000', '23505'], true);
    }
}
