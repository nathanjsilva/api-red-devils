<?php

namespace App\Services\Championship;

use App\Models\Championship;
use App\Models\ChampionshipPlayer;
use Illuminate\Support\Collection;

/** Números individuais derivados das partidas finalizadas do campeonato. */
class ChampionshipStatisticsService
{
    public function calculate(Championship $championship, ?string $phase = null): array
    {
        $matches = $championship->matches()
            ->where('status', 'finished')
            ->when($phase && $phase !== 'all', fn ($query) => $query->where('phase', $phase))
            ->with(['events', 'homeTeam', 'awayTeam', 'participations'])
            ->get();
        $events = $matches->pluck('events')->flatten();
        $participations = $matches->pluck('participations')->flatten();

        return $championship->players()->with(['player', 'teams'])->get()
            ->map(fn (ChampionshipPlayer $participant) => $this->participantRow($participant, $matches, $events, $participations))
            ->all();
    }

    /** Rankings: artilharia, assistências, MVP e goleiros (menos gols sofridos). */
    public function rankings(Championship $championship, ?string $phase = null): array
    {
        $stats = collect($this->calculate($championship, $phase));

        return [
            'scorers' => $stats->sortByDesc('goals')->values(),
            'assists' => $stats->sortByDesc('assists')->values(),
            'mvp' => $stats->sortByDesc('mvp')->values(),
            'goalkeepers' => $stats->where('position', 'goalkeeper')->sortBy('goals_conceded')->values(),
        ];
    }

    private function participantRow(ChampionshipPlayer $participant, Collection $matches, Collection $events, Collection $participations): array
    {
        $id = $participant->id;
        $teamId = $participant->teams->first()?->id;
        $goals = $events->where('scorer_id', $id)->where('own_goal', false)->count();
        $assists = $events->where('assist_id', $id)->count();
        $mvp = $participations->where('championship_player_id', $id)->where('mvp', true)->count();
        $played = $matches->filter(fn ($match) => $match->participations->contains('championship_player_id', $id));

        $wins = $draws = $losses = $conceded = $cleanSheets = 0;
        foreach ($played as $match) {
            $isHome = $match->home_team_id === $teamId;
            $for = $isHome ? $match->home_score : $match->away_score;
            $against = $isHome ? $match->away_score : $match->home_score;

            if ($for > $against) {
                $wins++;
            } elseif ($for === $against) {
                $draws++;
            } else {
                $losses++;
            }

            $conceded += (int) $against;
            if ($against === 0) {
                $cleanSheets++;
            }
        }

        $playedCount = $played->count();
        $isGoalkeeper = $participant->isGoalkeeper();

        return [
            'participant_id' => $id,
            'player' => $participant->player,
            'position' => $participant->player_type,
            'played' => $playedCount,
            'wins' => $wins,
            'draws' => $draws,
            'losses' => $losses,
            'goals' => $goals,
            'assists' => $assists,
            'goal_participations' => $goals + $assists,
            'mvp' => $mvp,
            'goals_conceded' => $isGoalkeeper ? $conceded : 0,
            'clean_sheets' => $isGoalkeeper ? $cleanSheets : 0,
            'goal_average' => $playedCount ? round($goals / $playedCount, 2) : 0,
            'assist_average' => $playedCount ? round($assists / $playedCount, 2) : 0,
        ];
    }
}
