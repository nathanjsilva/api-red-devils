<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use App\Models\ChampionshipMatch;
use Illuminate\Support\Facades\DB;

class ChampionshipFixtureService
{
    private const ROUNDS = 5;

    public function __construct(private readonly ChampionshipValidationService $validator) {}

    /**
     * Gera os 10 jogos da fase de grupos (round-robin de 5 equipes, uma folga por rodada).
     * Idempotente: não faz nada se a fase de grupos já existir.
     */
    public function generate(Championship $championship): void
    {
        DB::transaction(function () use ($championship) {
            $teams = $championship->teams()->orderBy('id')->get();
            BusinessRuleException::when($teams->count() !== 5, 'O campeonato precisa ter exatamente cinco equipes.');

            if ($championship->matches()->where('phase', 'group')->exists()) {
                return;
            }

            $isDraft = $championship->status === 'draft' && $championship->phase === 'setup';
            $isActive = $championship->status === 'active' && $championship->phase === 'group';
            BusinessRuleException::when(! $isDraft && ! $isActive, 'Os confrontos só podem ser gerados durante a configuração ou a fase classificatória.');

            if ($isDraft) {
                $this->validator->validateReady($championship);
            }

            $this->createRoundRobin($championship, $teams->pluck('id')->push(null)->values()->all());
        });
    }

    /** Método do círculo: a primeira posição fica fixa e as demais giram. */
    private function createRoundRobin(Championship $championship, array $rotation): void
    {
        for ($round = 1; $round <= self::ROUNDS; $round++) {
            for ($i = 0; $i < 3; $i++) {
                $home = $rotation[$i];
                $away = $rotation[count($rotation) - 1 - $i];

                if ($home && $away) {
                    ChampionshipMatch::create([
                        'championship_id' => $championship->id,
                        'home_team_id' => $home,
                        'away_team_id' => $away,
                        'phase' => 'group',
                        'round' => $round,
                    ]);
                }
            }

            $fixed = array_shift($rotation);
            $last = array_pop($rotation);
            array_unshift($rotation, $fixed);
            array_splice($rotation, 1, 0, [$last]);
        }
    }
}
