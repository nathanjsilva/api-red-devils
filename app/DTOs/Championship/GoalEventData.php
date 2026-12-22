<?php

namespace App\DTOs\Championship;

/** Gol registrado em uma partida do campeonato. */
final readonly class GoalEventData
{
    public function __construct(
        public int $teamId,
        public ?int $scorerId,
        public ?int $assistId,
        public bool $ownGoal,
        public ?int $minute,
    ) {}

    public static function fromArray(array $data): self
    {
        $int = fn (string $key) => isset($data[$key]) ? (int) $data[$key] : null;

        return new self((int) $data['team_id'], $int('scorer_id'), $int('assist_id'), (bool) ($data['own_goal'] ?? false), $int('minute'));
    }

    public function attributes(): array
    {
        return [
            'team_id' => $this->teamId,
            'scorer_id' => $this->scorerId,
            'assist_id' => $this->assistId,
            'own_goal' => $this->ownGoal,
            'minute' => $this->minute,
        ];
    }
}
