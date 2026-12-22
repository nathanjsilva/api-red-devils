<?php

namespace App\Exceptions;

class InsufficientFieldPlayersException extends BusinessRuleException
{
    public function __construct(string $message = 'Número insuficiente de jogadores de linha.')
    {
        parent::__construct($message, 400);
    }
}
