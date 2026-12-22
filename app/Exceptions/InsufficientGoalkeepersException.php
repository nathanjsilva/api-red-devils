<?php

namespace App\Exceptions;

class InsufficientGoalkeepersException extends BusinessRuleException
{
    public function __construct(string $message = 'Número insuficiente de goleiros.')
    {
        parent::__construct($message, 400);
    }
}
