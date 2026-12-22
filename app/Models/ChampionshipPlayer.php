<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChampionshipPlayer extends Model
{
    /** Posições esportivas elegíveis ao Xerifão. */
    private const DEFENSIVE_POSITIONS = ['defensor', 'zagueiro', 'fixo', 'ala'];

    protected $fillable = ['championship_id', 'player_id', 'player_type', 'stone_group', 'stone_level', 'sport_position'];

    protected $casts = ['stone_level' => 'float'];

    public function isGoalkeeper(): bool
    {
        return $this->player_type === 'goalkeeper';
    }

    public function isDefender(): bool
    {
        return in_array(mb_strtolower((string) $this->sport_position), self::DEFENSIVE_POSITIONS, true);
    }

    public function player()
    {
        return $this->belongsTo(Player::class);
    }

    public function championship()
    {
        return $this->belongsTo(Championship::class);
    }

    public function teams()
    {
        return $this->belongsToMany(ChampionshipTeam::class, 'championship_team_players');
    }

    public function voter()
    {
        return $this->hasOne(ChampionshipVoter::class);
    }
}
