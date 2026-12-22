<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use Illuminate\Support\Facades\DB;

/** Ciclo de vida do campeonato: criação e início. */
class ChampionshipService
{
    /** Equipes criadas automaticamente em todo campeonato novo. */
    public const DEFAULT_TEAMS = ['Surubeiros FC', 'Hardworkers FC', 'Borracha Fraca FC', 'Fimose FC', 'Transformers FC'];

    public function __construct(
        private readonly ChampionshipAwardService $awards,
        private readonly ChampionshipValidationService $validator,
        private readonly ChampionshipAuditService $audit,
        private readonly ChampionshipStandingsService $standings,
    ) {}

    public function create(array $attributes): Championship
    {
        return DB::transaction(function () use ($attributes) {
            $championship = Championship::create($attributes);
            foreach (self::DEFAULT_TEAMS as $name) {
                $championship->teams()->create(['name' => $name]);
            }
            $this->awards->seed($championship);

            return $championship->load('teams');
        });
    }

    /**
     * Visão completa: campeonato, classificação, partidas e campeão (com campanha
     * e jogos decisivos) quando a final estiver encerrada.
     */
    public function overview(Championship $championship): array
    {
        $matches = $championship->matches()
            ->with(['homeTeam.players.player', 'awayTeam.players.player', 'odds'])
            ->orderBy('phase')->orderBy('round')
            ->get();
        $standings = $this->standings->calculate($championship);
        $final = $matches->first(fn ($match) => $match->phase === 'final' && $match->status === 'finished');

        $champion = $final?->qualified_team_id ? $championship->teams()->with('players.player')->find($final->qualified_team_id) : null;
        if ($champion) {
            $champion->campaign = collect($standings)->firstWhere('team_id', $champion->id);
            $champion->decisive_matches = $matches->whereIn('phase', ['semi_final', 'challenger_final', 'final'])->where('status', 'finished')->values();
        }

        return [
            'championship' => $championship->load(['teams.players.player', 'players.player']),
            'standings' => $standings,
            'matches' => $matches,
            'champion' => $champion,
        ];
    }

    public function start(Championship $championship): Championship
    {
        BusinessRuleException::when(! $championship->isDraft(), 'Somente um campeonato em rascunho pode ser iniciado.');
        $this->validator->validateReady($championship);

        $championship->update(['status' => 'active', 'phase' => 'group']);
        $this->audit->record($championship->id, 'championship.started', $championship);

        return $championship->fresh();
    }
}
