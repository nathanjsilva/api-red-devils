<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\JsonResponse;

/**
 * Violação de regra de negócio. Renderizada como JSON `{message, error, ...context}`
 * com o status informado (422 por padrão).
 */
class BusinessRuleException extends DomainException
{
    /**
     * @param  array<string, mixed>  $context  Campos extras incluídos na resposta.
     */
    public function __construct(
        string $message,
        private readonly int $status = 422,
        private readonly ?string $detail = null,
        private readonly array $context = [],
    ) {
        parent::__construct($message);
    }

    public static function when(bool $condition, string $message, int $status = 422): void
    {
        if ($condition) {
            throw new static($message, $status);
        }
    }

    public function status(): int
    {
        return $this->status;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'error' => $this->detail ?? $this->getMessage(),
            ...$this->context,
        ], $this->status);
    }
}
