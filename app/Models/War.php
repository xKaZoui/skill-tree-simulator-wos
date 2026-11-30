<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class War extends Model
{
    public const PUBLIC = false;

    // the war leaderboard on the official site
    public const SOURCE = 'https://www.worldofsecrets.net/leaderboard/war/7';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'game_time' => 'datetime',
        'game_date' => 'date',
        'winner_faction' => 'integer',
    ];

    // this war on the official leaderboard (?war=2026-11-29T23:00:00+03:00; game_time is stored in game time (ksa), +03:00)
    public function sourceUrl(): string
    {
        return self::SOURCE.'?'.http_build_query(['war' => $this->game_time->format('Y-m-d\TH:i:s').'+03:00']);
    }

    public function players(): HasMany
    {
        return $this->hasMany(WarPlayer::class);
    }
}
