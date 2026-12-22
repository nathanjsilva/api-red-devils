<?php

namespace App\Http\Requests\Pelada;

/** Mensagens compartilhadas pelos requests de estatística por pelada. */
final class MatchPlayerMessages
{
    public const GOALKEEPER_CONCEDED = 'Goleiros devem ter o campo "gols sofridos" preenchido.';

    /** @return array<string, string> */
    public static function all(): array
    {
        return [
            'player_id.exists' => 'Jogador não encontrado.',
            'pelada_id.exists' => 'Pelada não encontrada.',
            'goals.integer' => 'Gols deve ser um número inteiro.',
            'goals.min' => 'Gols não pode ser negativo.',
            'assists.integer' => 'Assistências deve ser um número inteiro.',
            'assists.min' => 'Assistências não pode ser negativo.',
            'result.in' => 'Resultado deve ser: win, loss ou draw.',
            'goals_conceded.integer' => 'Gols sofridos deve ser um número inteiro.',
            'goals_conceded.min' => 'Gols sofridos não pode ser negativo.',
        ];
    }
}
