<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ChampionshipAwardCategory extends Model
{
    protected $fillable = ['championship_id', 'name', 'description', 'type', 'goalkeepers_only', 'published', 'voting_open', 'is_active'];

    protected $casts = ['goalkeepers_only' => 'boolean', 'published' => 'boolean', 'voting_open' => 'boolean', 'is_active' => 'boolean'];

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isAvailable(): bool
    {
        return (bool) $this->is_active;
    }

    /** Categoria votável, ativa, aberta e ainda não publicada. */
    public function acceptsVotes(): bool
    {
        return $this->isAvailable() && $this->type === 'vote' && ! $this->published && $this->voting_open;
    }

    /** Regra do Xerifão: apenas defensores são elegíveis. */
    public function isDefenderOnly(): bool
    {
        return str_contains(mb_strtolower($this->name), 'xerif');
    }

    public function championship()
    {
        return $this->belongsTo(Championship::class);
    }

    public function votes()
    {
        return $this->hasMany(ChampionshipVote::class);
    }

    public function results()
    {
        return $this->hasMany(ChampionshipAwardResult::class);
    }
}
