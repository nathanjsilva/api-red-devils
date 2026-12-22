<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use App\Models\ChampionshipMatch;
use Illuminate\Support\Facades\DB;

/**
 * Mata-mata: semifinais (2º×5º, 3º×4º), challenger final entre os vencedores
 * e final contra o 1º colocado da fase de grupos.
 */
class ChampionshipPlayoffService
{
    public function __construct(private readonly ChampionshipStandingsService $standings) {}

    public function generate(Championship $championship): void
    {
        DB::transaction(function () use ($championship) {
            if ($championship->matches()->where('phase', 'semi_final')->exists()) {
                return;
            }

            BusinessRuleException::when($championship->status !== 'active' || $championship->phase !== 'group', 'O campeonato precisa estar na fase de grupos para gerar os playoffs.');

            $standings = $this->standings->calculate($championship);
            $groupMatches = $championship->matches()->where('phase', 'group');
            BusinessRuleException::when(
                count($standings) !== 5 || $groupMatches->count() !== 10 || $groupMatches->where('status', '!=', 'finished')->exists(),
                'Conclua os dez jogos da primeira fase.',
            );

            $championship->update(['standings_snapshot' => $standings]);
            $team = fn (int $position) => $standings[$position - 1]['team_id'];
            $this->createMatch($championship, 'semi_final', $team(2), $team(5));
            $this->createMatch($championship, 'semi_final', $team(3), $team(4));
            $championship->update(['status' => 'playoffs', 'phase' => 'playoffs']);
        });
    }

    /** Registra o classificado de uma partida finalizada do mata-mata e cria a próxima fase. */
    public function advance(ChampionshipMatch $match): void
    {
        if ($match->isGroupStage()) {
            return;
        }

        $winner = $match->winnerTeamId();
        $match->update(['qualified_team_id' => $winner]);
        $championship = $match->championship()->first();

        match ($match->phase) {
            'semi_final' => $this->createChallengerFinalWhenReady($championship),
            'challenger_final' => $this->createMatch($championship, 'final', $this->standings->calculate($championship)[0]['team_id'], $winner),
            'final' => $championship->update(['status' => 'finished', 'phase' => 'finished']),
            default => null,
        };
    }

    private function createChallengerFinalWhenReady(Championship $championship): void
    {
        $semiFinals = $championship->matches()->where('phase', 'semi_final');

        if ((clone $semiFinals)->where('status', 'finished')->count() === 2) {
            $winners = $semiFinals->pluck('qualified_team_id')->values();
            $this->createMatch($championship, 'challenger_final', $winners[0], $winners[1]);
        }
    }

    private function createMatch(Championship $championship, string $phase, int $homeTeamId, int $awayTeamId): ChampionshipMatch
    {
        return ChampionshipMatch::firstOrCreate(
            ['championship_id' => $championship->id, 'phase' => $phase, 'home_team_id' => $homeTeamId, 'away_team_id' => $awayTeamId],
            ['status' => 'scheduled'],
        );
    }
}
