<?php

namespace App\Services\Championship;

use App\Models\Championship;
use App\Models\ChampionshipTeam;
use Illuminate\Support\Collection;

/**
 * Classificação da fase de grupos: vitória 3, empate 1, derrota 0.
 * Desempate: pontos, vitórias, saldo, gols pró, confronto direto,
 * desempate administrativo e, por fim, id da equipe.
 * Após os playoffs, devolve o snapshot salvo.
 */
class ChampionshipStandingsService
{
    private const NUMERIC_CRITERIA = ['points', 'wins', 'goal_difference', 'goals_for'];

    public function calculate(Championship $championship): array
    {
        if (in_array($championship->phase, ['playoffs', 'finished'], true) && $championship->standings_snapshot) {
            return $championship->standings_snapshot;
        }

        $table = $championship->teams()->with(['homeMatches', 'awayMatches'])->get()
            ->map(fn (ChampionshipTeam $team) => $this->teamRow($team));

        $groupMatches = $championship->matches()->where('status', 'finished')->where('phase', 'group')->get();
        $tieBreakers = $championship->tieBreakers()->get();

        return $table
            ->sort(fn (array $a, array $b) => $this->compare($a, $b, $groupMatches, $tieBreakers))
            ->values()
            ->map(fn (array $row, int $index) => ['position' => $index + 1, ...$row])
            ->all();
    }

    private function teamRow(ChampionshipTeam $team): array
    {
        $row = [
            'team_id' => $team->id, 'name' => $team->name, 'crest_path' => $team->crest_path,
            'points' => 0, 'played' => 0, 'wins' => 0, 'draws' => 0, 'losses' => 0, 'goals_for' => 0, 'goals_against' => 0,
        ];

        $matches = $team->homeMatches->merge($team->awayMatches)->where('status', 'finished')->where('phase', 'group');
        foreach ($matches as $match) {
            $isHome = $match->home_team_id === $team->id;
            $for = (int) ($isHome ? $match->home_score : $match->away_score);
            $against = (int) ($isHome ? $match->away_score : $match->home_score);

            $row['played']++;
            $row['goals_for'] += $for;
            $row['goals_against'] += $against;

            if ($for > $against) {
                $row['wins']++;
                $row['points'] += 3;
            } elseif ($for === $against) {
                $row['draws']++;
                $row['points']++;
            } else {
                $row['losses']++;
            }
        }

        $row['goal_difference'] = $row['goals_for'] - $row['goals_against'];
        $row['win_rate'] = $row['played'] ? round($row['points'] / ($row['played'] * 3) * 100, 2) : 0;

        return $row;
    }

    private function compare(array $a, array $b, Collection $groupMatches, Collection $tieBreakers): int
    {
        foreach (self::NUMERIC_CRITERIA as $field) {
            if ($a[$field] !== $b[$field]) {
                return $a[$field] < $b[$field] ? 1 : -1;
            }
        }

        $headToHead = $groupMatches->first(fn ($match) => $match->involvesTeam($a['team_id']) && $match->involvesTeam($b['team_id']));
        if ($headToHead) {
            $aIsHome = $headToHead->home_team_id === $a['team_id'];
            $aScore = $aIsHome ? $headToHead->home_score : $headToHead->away_score;
            $bScore = $aIsHome ? $headToHead->away_score : $headToHead->home_score;
            if ($aScore !== $bScore) {
                return $aScore < $bScore ? 1 : -1;
            }
        }

        $decision = $tieBreakers->first(fn ($tie) => in_array($a['team_id'], [$tie->team_a_id, $tie->team_b_id], true)
            && in_array($b['team_id'], [$tie->team_a_id, $tie->team_b_id], true));
        if ($decision) {
            return $decision->winner_id === $a['team_id'] ? -1 : 1;
        }

        return $a['team_id'] <=> $b['team_id'];
    }
}
