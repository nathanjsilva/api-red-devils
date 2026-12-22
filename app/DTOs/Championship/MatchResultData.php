<?php

namespace App\DTOs\Championship;

/** Resultado informado para uma partida do campeonato. */
final readonly class MatchResultData
{
    public function __construct(
        public int $homeScore,
        public int $awayScore,
        public ?int $homePenaltyScore,
        public ?int $awayPenaltyScore,
        public string $status,
        private bool $penaltiesProvided = false,
    ) {}

    public static function fromArray(array $data): self
    {
        $int = fn (string $key) => isset($data[$key]) ? (int) $data[$key] : null;

        return new self(
            (int) $data['home_score'],
            (int) $data['away_score'],
            $int('home_penalty_score'),
            $int('away_penalty_score'),
            $data['status'],
            array_key_exists('home_penalty_score', $data) || array_key_exists('away_penalty_score', $data),
        );
    }

    public function isDraw(): bool
    {
        return $this->homeScore === $this->awayScore;
    }

    public function hasPenalties(): bool
    {
        return $this->homePenaltyScore !== null && $this->awayPenaltyScore !== null;
    }

    public function isFinished(): bool
    {
        return $this->status === 'finished';
    }

    /** Atributos persistidos; pênaltis só são gravados quando enviados na requisição. */
    public function attributes(): array
    {
        $attributes = ['home_score' => $this->homeScore, 'away_score' => $this->awayScore, 'status' => $this->status];

        if ($this->penaltiesProvided) {
            $attributes['home_penalty_score'] = $this->homePenaltyScore;
            $attributes['away_penalty_score'] = $this->awayPenaltyScore;
        }

        return $attributes;
    }
}
