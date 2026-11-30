<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class WarPlayer extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function war(): BelongsTo
    {
        return $this->belongsTo(War::class);
    }

    // every player once (charId), with the name, guild and faction of their latest war, for the player search
    public static function searchList(): Collection
    {
        return static::query()
            ->orderBy('war_id')
            ->get(['character_id', 'name', 'guild_id', 'guild_name', 'faction_id'])
            ->groupBy('character_id')
            ->map(fn (Collection $rows, int $id) => [
                'id' => $id,
                'name' => $rows->last()->name,
                'guild' => $rows->last()->guild_name ?? '',
                'emblem' => $rows->last()->guild_id !== null && is_file(public_path("images/war/guilds/{$rows->last()->guild_id}.webp"))
                    ? asset("images/war/guilds/{$rows->last()->guild_id}.webp")
                    : null,
                'faction' => $rows->last()->faction_id,
            ])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
