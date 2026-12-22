<?php

namespace App\Services\Championship;

use App\Exceptions\BusinessRuleException;
use App\Models\Championship;
use App\Models\ChampionshipPlayer;
use App\Models\ChampionshipVoter;
use App\Support\UniqueConstraint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Identidade de votação por PIN: cadastro, login com bloqueio progressivo,
 * sessões (token SHA-256, 12 h) e manutenção administrativa.
 */
class ChampionshipVoterService
{
    private const SESSION_HOURS = 12;

    private const MAX_FAILED_ATTEMPTS = 5;

    private const LOCK_MINUTES = 15;

    private const LOGIN_ATTEMPTS_PER_MINUTE = 20;

    private const SESSION_EXPIRED = 'A sessão de votação expirou. Identifique-se novamente.';

    public function __construct(private readonly ChampionshipAuditService $audit) {}

    /** @return array{0: ChampionshipVoter, 1: string} votante e token de sessão */
    public function register(Championship $championship, int $participantId, string $pin): array
    {
        $participant = $championship->players()->whereKey($participantId)->first();
        BusinessRuleException::when(! $participant, 'O jogador selecionado não pertence a este campeonato.');
        $duplicated = 'Este jogador já possui cadastro para votar.';

        try {
            [$voter, $token] = DB::transaction(function () use ($championship, $participant, $pin, $duplicated) {
                $participant = ChampionshipPlayer::query()->whereKey($participant->id)->lockForUpdate()->firstOrFail();
                BusinessRuleException::when(
                    ChampionshipVoter::where('championship_id', $championship->id)->where('championship_player_id', $participant->id)->exists(),
                    $duplicated,
                    409,
                );

                $voter = ChampionshipVoter::create([
                    'championship_id' => $championship->id,
                    'championship_player_id' => $participant->id,
                    'pin_hash' => Hash::make($pin),
                ]);

                return [$voter, $this->issueSession($voter)];
            });
        } catch (Throwable $exception) {
            throw UniqueConstraint::violated($exception) ? new BusinessRuleException($duplicated, 409) : $exception;
        }

        return [$voter->fresh(['championshipPlayer.player']), $token];
    }

    /**
     * Login por PIN. Após 5 erros o cadastro fica bloqueado por 15 minutos;
     * além disso há limite de tentativas por IP.
     *
     * @return array{0: ChampionshipVoter, 1: string}
     */
    public function login(Championship $championship, int $participantId, string $pin, string $clientIp): array
    {
        $limiterKey = 'championship-voter-login:'.$championship->id.':'.hash('sha256', $clientIp);
        BusinessRuleException::when(
            RateLimiter::tooManyAttempts($limiterKey, self::LOGIN_ATTEMPTS_PER_MINUTE),
            'Muitas tentativas de identificação. Tente novamente em um minuto.',
            429,
        );
        RateLimiter::hit($limiterKey, 60);

        // O estado é devolvido (não lançado) para que o contador de falhas seja persistido.
        $result = DB::transaction(function () use ($championship, $participantId, $pin) {
            $voter = ChampionshipVoter::query()
                ->where('championship_id', $championship->id)
                ->where('championship_player_id', $participantId)
                ->lockForUpdate()
                ->first();

            if (! $voter) {
                return ['state' => 'invalid'];
            }

            if ($voter->isLocked()) {
                return ['state' => 'locked'];
            }

            if ($voter->locked_until) {
                $voter->failed_attempts = 0;
                $voter->locked_until = null;
            }

            if (! Hash::check($pin, $voter->pin_hash)) {
                $this->registerFailedAttempt($voter);

                return ['state' => $voter->locked_until ? 'locked' : 'invalid'];
            }

            return ['state' => 'ok', 'token' => $this->issueSession($voter), 'voter' => $voter->fresh(['championshipPlayer.player'])];
        });

        BusinessRuleException::when($result['state'] === 'locked', 'Identificação temporariamente bloqueada. Tente novamente em 15 minutos.', 429);
        BusinessRuleException::when($result['state'] === 'invalid', 'Não foi possível identificar o votante. Confira o jogador e o PIN.');

        RateLimiter::clear($limiterKey);

        return [$result['voter'], $result['token']];
    }

    /**
     * Resolve o votante pela sessão; sessão expirada é limpa.
     *
     * @return array{0: ChampionshipVoter, 1: string} votante e hash do token
     */
    public function authenticate(int $championshipId, string $token): array
    {
        BusinessRuleException::when($token === '', 'Identifique-se para votar.', 401);

        $tokenHash = hash('sha256', $token);
        $voter = ChampionshipVoter::query()
            ->with(['championshipPlayer.player'])
            ->where('championship_id', $championshipId)
            ->where('session_token_hash', $tokenHash)
            ->first();

        if (! $voter?->hasActiveSession()) {
            $voter?->clearSession();

            throw new BusinessRuleException(self::SESSION_EXPIRED, 401);
        }

        return [$voter, $tokenHash];
    }

    public function logout(ChampionshipVoter $voter): void
    {
        $voter->clearSession();
    }

    /** Revincula o cadastro a outro participante do mesmo campeonato e encerra a sessão. */
    public function relink(ChampionshipVoter $voter, int $participantId): ChampionshipVoter
    {
        $newParticipant = ChampionshipPlayer::query()->where('championship_id', $voter->championship_id)->whereKey($participantId)->first();
        BusinessRuleException::when(! $newParticipant, 'O jogador selecionado não pertence ao campeonato do cadastro.');
        $conflict = 'Este jogador já possui outro cadastro de votação.';

        try {
            return DB::transaction(function () use ($voter, $newParticipant, $conflict) {
                $voter = ChampionshipVoter::query()->whereKey($voter->id)->lockForUpdate()->firstOrFail();
                BusinessRuleException::when(
                    ChampionshipVoter::where('championship_id', $voter->championship_id)
                        ->where('championship_player_id', $newParticipant->id)
                        ->where('id', '<>', $voter->id)
                        ->exists(),
                    $conflict,
                    409,
                );

                $previousParticipantId = $voter->championship_player_id;
                if ($previousParticipantId !== $newParticipant->id) {
                    $voter->forceFill([
                        'championship_player_id' => $newParticipant->id,
                        'session_token_hash' => null,
                        'session_expires_at' => null,
                    ])->save();

                    $this->audit->record($voter->championship_id, 'voter.player.relinked', $voter, [
                        'previous_championship_player_id' => $previousParticipantId,
                        'new_championship_player_id' => $newParticipant->id,
                    ]);
                }

                return $voter->fresh(['championshipPlayer.player']);
            });
        } catch (Throwable $exception) {
            throw UniqueConstraint::violated($exception) ? new BusinessRuleException($conflict, 409) : $exception;
        }
    }

    /** Novo PIN: zera bloqueio e encerra a sessão atual. */
    public function resetPin(ChampionshipVoter $voter, string $pin): void
    {
        DB::transaction(function () use ($voter, $pin) {
            $voter = ChampionshipVoter::query()->whereKey($voter->id)->lockForUpdate()->firstOrFail();
            $voter->forceFill([
                'pin_hash' => Hash::make($pin),
                'failed_attempts' => 0,
                'locked_until' => null,
                'session_token_hash' => null,
                'session_expires_at' => null,
            ])->save();

            $this->audit->record($voter->championship_id, 'voter.pin.reset', $voter);
        });
    }

    private function registerFailedAttempt(ChampionshipVoter $voter): void
    {
        $voter->failed_attempts++;
        if ($voter->failed_attempts >= self::MAX_FAILED_ATTEMPTS) {
            $voter->failed_attempts = self::MAX_FAILED_ATTEMPTS;
            $voter->locked_until = now()->addMinutes(self::LOCK_MINUTES);
        }
        $voter->save();
    }

    private function issueSession(ChampionshipVoter $voter): string
    {
        $token = Str::random(80);
        $voter->forceFill([
            'session_token_hash' => hash('sha256', $token),
            'session_expires_at' => now()->addHours(self::SESSION_HOURS),
            'failed_attempts' => 0,
            'locked_until' => null,
        ])->save();

        return $token;
    }
}
