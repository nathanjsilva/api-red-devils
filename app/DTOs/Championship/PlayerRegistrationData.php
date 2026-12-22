<?php

namespace App\DTOs\Championship;

/** Inscrição de um jogador no campeonato. */
final readonly class PlayerRegistrationData
{
    public function __construct(
        public int $playerId,
        public string $playerType,
        public int $stoneGroup,
        public ?float $stoneLevel,
        public ?string $sportPosition,
        public ?int $teamId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            playerId: (int) $data['player_id'],
            playerType: $data['player_type'],
            stoneGroup: (int) $data['stone_group'],
            stoneLevel: isset($data['stone_level']) ? (float) $data['stone_level'] : null,
            sportPosition: $data['sport_position'] ?? null,
            teamId: isset($data['team_id']) ? (int) $data['team_id'] : null,
        );
    }

    public function isGoalkeeper(): bool
    {
        return $this->playerType === 'goalkeeper';
    }

    /** Atributos persistidos em `championship_players`. */
    public function attributes(): array
    {
        return [
            'player_id' => $this->playerId,
            'player_type' => $this->playerType,
            'stone_group' => $this->stoneGroup,
            'stone_level' => $this->stoneLevel,
            'sport_position' => $this->sportPosition,
        ];
    }
}
