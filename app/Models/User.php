<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'password',
        'profile',
        'player_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->profile === 'admin';
    }

    /** Vincula (ou desvincula, com null) o usuário a um jogador ainda livre. */
    public function linkToPlayer(?int $playerId): void
    {
        BusinessRuleException::when(
            $playerId !== null && self::where('player_id', $playerId)->whereKeyNot($this->id)->exists(),
            'Este jogador já está vinculado a outro usuário.',
        );

        $this->update(['player_id' => $playerId]);
    }

    public function player()
    {
        return $this->belongsTo(Player::class);
    }
}
