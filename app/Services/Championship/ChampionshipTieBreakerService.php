<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use App\Models\ChampionshipTieBreaker;

/** Desempate administrativo (sorteio) entre duas equipes na fase de grupos. */
class ChampionshipTieBreakerService
{
    public function __construct(private readonly ChampionshipAuditService $audit) {}

    public function resolve(Championship $championship, int $teamAId, int $teamBId, int $winnerId, int $resolvedBy): ChampionshipTieBreaker
    {
        BusinessRuleException::when($championship->phase !== 'group', 'O desempate só pode ser resolvido na primeira fase.');
        BusinessRuleException::when($teamAId === $teamBId || ! in_array($winnerId, [$teamAId, $teamBId], true), 'Equipes inválidas para o desempate.');
        BusinessRuleException::when($championship->teams()->whereIn('id', [$teamAId, $teamBId])->count() !== 2, 'As equipes precisam pertencer a este campeonato.');

        $tie = ChampionshipTieBreaker::updateOrCreate(
            ['championship_id' => $championship->id, 'team_a_id' => min($teamAId, $teamBId), 'team_b_id' => max($teamAId, $teamBId)],
            ['winner_id' => $winnerId, 'resolved_by' => $resolvedBy, 'reason' => 'administrative_draw'],
        );
        $this->audit->record($championship->id, 'standings.tie_breaker.resolved', $tie, [
            'team_a_id' => $teamAId,
            'team_b_id' => $teamBId,
            'winner_id' => $winnerId,
        ]);

        return $tie;
    }
}
