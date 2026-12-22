<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;

class ChampionshipValidationService
{
    public function validateReady(Championship $championship): void
    {
        BusinessRuleException::when($championship->teams()->count() !== 5, 'O campeonato precisa ter exatamente cinco equipes.');
        BusinessRuleException::when($championship->players()->where('player_type', 'field')->count() !== 25, 'O campeonato precisa ter 25 jogadores de linha.');
        BusinessRuleException::when($championship->players()->where('player_type', 'goalkeeper')->count() !== 5, 'O campeonato precisa ter cinco goleiros.');
        foreach ($championship->teams()->with('players')->get() as $team) {
            BusinessRuleException::when($team->players->where('player_type', 'field')->count() !== 5, "A equipe {$team->name} precisa de cinco jogadores de linha.");
            BusinessRuleException::when($team->players->where('player_type', 'field')->pluck('stone_group')->unique()->count() !== 5, "A equipe {$team->name} precisa de uma Pedra de cada grupo.");
            BusinessRuleException::when($team->players->where('player_type', 'goalkeeper')->count() !== 1, "A equipe {$team->name} precisa de um goleiro.");
        }
    }
}
