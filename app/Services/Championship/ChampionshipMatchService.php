<?php

namespace App\Services\Championship;

use App\DTOs\Championship\GoalEventData;
use App\DTOs\Championship\MatchResultData;
use App\Exceptions\BusinessRuleException;
use App\Models\ChampionshipMatch;
use App\Models\ChampionshipMatchEvent;
use App\Models\ChampionshipMatchParticipation;
use App\Models\ChampionshipTeam;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Súmula das partidas: resultado, gols e participações. */
class ChampionshipMatchService
{
    public function __construct(private readonly ChampionshipPlayoffService $playoffs) {}

    public function recordResult(ChampionshipMatch $match, MatchResultData $result): ChampionshipMatch
    {
        if (! $match->isGroupStage() && $result->isDraw()) {
            BusinessRuleException::when(! $result->hasPenalties(), 'Eliminatórias empatadas exigem pênaltis.');
            BusinessRuleException::when($result->homePenaltyScore === $result->awayPenaltyScore, 'Os pênaltis precisam definir um vencedor.');
        }

        $match->update($result->attributes());
        if ($result->isFinished()) {
            $this->playoffs->advance($match->fresh());
        }

        return $match->fresh(['homeTeam', 'awayTeam']);
    }

    public function addGoal(ChampionshipMatch $match, GoalEventData $goal): ChampionshipMatchEvent
    {
        BusinessRuleException::when($match->status === 'finished', 'Partidas finalizadas não podem receber novos eventos.');
        BusinessRuleException::when($match->status === 'cancelled', 'Partidas canceladas não podem receber novos eventos.');

        $team = $this->matchTeam($match, $goal->teamId);
        BusinessRuleException::when(! $team, 'Equipe não participa desta partida.');

        $teamPlayerIds = $team->players->pluck('id');
        $participates = fn (int $id) => $match->participations()->where('championship_player_id', $id)->exists();

        if ($goal->scorerId) {
            BusinessRuleException::when(! $participates($goal->scorerId), 'O autor precisa estar marcado como participante.');
            BusinessRuleException::when(! $teamPlayerIds->contains($goal->scorerId), 'Autor do gol não pertence à equipe.');
        }

        if ($goal->assistId) {
            BusinessRuleException::when(! $goal->scorerId, 'A assistência precisa estar vinculada a um autor do gol.');
            BusinessRuleException::when(! $teamPlayerIds->contains($goal->assistId) || $goal->assistId === $goal->scorerId, 'Assistência inválida.');
            BusinessRuleException::when(! $participates($goal->assistId), 'O assistente precisa estar marcado como participante.');
        }

        $event = $match->events()->create($goal->attributes());
        $this->recalculateScore($match);

        return $event;
    }

    public function updateGoal(ChampionshipMatchEvent $event, array $attributes): ChampionshipMatchEvent
    {
        $this->assertEditable($event->match, 'Eventos só podem ser alterados em partidas agendadas.');

        $event->update($attributes);
        $this->recalculateScore($event->match);

        return $event->fresh();
    }

    public function deleteGoal(ChampionshipMatchEvent $event): void
    {
        $match = $event->match;
        $this->assertEditable($match, 'Eventos só podem ser alterados em partidas agendadas.');

        $event->delete();
        $this->recalculateScore($match);
    }

    /**
     * Substitui a lista de participantes (e o MVP). Não permite retirar quem
     * já está vinculado a um gol ou assistência.
     *
     * @param  array<int, int>  $participantIds
     */
    public function setParticipation(ChampionshipMatch $match, array $participantIds, ?int $mvpId): Collection
    {
        $this->assertEditable($match, 'Participações só podem ser alteradas em partidas agendadas.');
        $participantIds = array_map('intval', $participantIds);

        return DB::transaction(function () use ($match, $participantIds, $mvpId) {
            $eligible = $match->homeTeam->players->merge($match->awayTeam->players)->pluck('id');
            BusinessRuleException::when(collect($participantIds)->diff($eligible)->isNotEmpty(), 'Participante não pertence a uma equipe do jogo.');
            BusinessRuleException::when($mvpId !== null && ! in_array($mvpId, $participantIds, true), 'O MVP precisa participar do jogo.');

            $removed = $match->participations()->pluck('championship_player_id')->diff($participantIds);
            if ($removed->isNotEmpty()) {
                $hasReferencedEvents = $match->events()
                    ->where(fn ($query) => $query->whereIn('scorer_id', $removed)->orWhereIn('assist_id', $removed))
                    ->exists();
                BusinessRuleException::when($hasReferencedEvents, 'Remova ou ajuste os eventos antes de retirar um participante.');
            }

            $match->participations()->delete();
            foreach ($participantIds as $id) {
                ChampionshipMatchParticipation::create([
                    'match_id' => $match->id,
                    'championship_player_id' => $id,
                    'mvp' => $id === $mvpId,
                ]);
            }

            return $match->participations()->get();
        });
    }

    private function assertEditable(ChampionshipMatch $match, string $message): void
    {
        BusinessRuleException::when(! $match->isScheduled(), $message);
    }

    private function matchTeam(ChampionshipMatch $match, int $teamId): ?ChampionshipTeam
    {
        $match->load(['homeTeam.players', 'awayTeam.players']);

        return match ($teamId) {
            $match->home_team_id => $match->homeTeam,
            $match->away_team_id => $match->awayTeam,
            default => null,
        };
    }

    /** Placar derivado dos eventos; gol contra conta para o adversário. */
    private function recalculateScore(ChampionshipMatch $match): void
    {
        $score = [$match->home_team_id => 0, $match->away_team_id => 0];

        foreach ($match->events()->get() as $event) {
            $scoredFor = $event->own_goal
                ? ($event->team_id === $match->home_team_id ? $match->away_team_id : $match->home_team_id)
                : $event->team_id;

            if (array_key_exists($scoredFor, $score)) {
                $score[$scoredFor]++;
            }
        }

        $match->update(['home_score' => $score[$match->home_team_id], 'away_score' => $score[$match->away_team_id]]);
    }
}
