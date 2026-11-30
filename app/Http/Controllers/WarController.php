<?php

namespace App\Http\Controllers;

use App\Models\War;
use App\Models\WarPlayer;
use App\Wars\WarImporter;
use App\Wars\WarTime;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class WarController extends Controller
{
    private const DAYS = 8;

    public function show(?string $slug = null): View
    {
        $war = $slug === null
            ? War::query()->orderByDesc('game_time')->firstOrFail()
            : War::query()->where('slug', $slug)->firstOrFail();

        $latest = War::query()->max('game_date');
        $end = $war->game_date->diffInDays(Carbon::parse($latest)) < self::DAYS
            ? Carbon::parse($latest)
            : $war->game_date->copy();
        $first = $end->copy()->subDays(self::DAYS - 1);

        $wars = War::query()
            ->whereBetween('game_date', [$first->toDateString(), $end->toDateString()])
            ->orderBy('game_time')
            ->get()
            ->groupBy(fn (War $w) => $w->game_date->toDateString());

        $locale = app()->getLocale();
        // today and yesterday in game time (KSA), compared as dates
        $today = now(WarImporter::GAME_TIMEZONE)->toDateString();
        $yesterday = now(WarImporter::GAME_TIMEZONE)->subDay()->toDateString();
        $days = collect(range(0, self::DAYS - 1))->map(function (int $back) use ($end, $wars, $war, $locale, $today, $yesterday) {
            $date = $end->copy()->subDays($back);
            $label = match ($date->toDateString()) {
                $today => __('war.today'),
                $yesterday => __('war.yesterday'),
                default => $date->locale($locale)->translatedFormat(__('war.day_format')),
            };

            return [
                'key' => $date->toDateString(),
                'label' => $label,
                'wars' => ($wars[$date->toDateString()] ?? collect())->map(fn (War $w) => [
                    'url' => route('war', $w->slug),
                    'time' => WarTime::time($w->game_time),
                    'players' => $w->total_players,
                    'current' => $w->id === $war->id,
                ])->values(),
            ];
        });

        $players = $war->players()->orderBy('position')->get();

        $guildIds = $players->pluck('guild_id')->filter()->unique()->values();
        $names = WarPlayer::query()
            ->whereIn('guild_id', $guildIds)
            ->whereNotNull('guild_name')
            ->orderBy('war_id')
            ->pluck('guild_name', 'guild_id');

        return view('war.show', [
            'title' => __('war.title'),
            'war' => $war,
            'date' => $war->game_time->locale($locale)->translatedFormat(__('war.date_format')),
            'time' => WarTime::time($war->game_time),
            'weekUrl' => route('war.week', $war->game_date->copy()->startOfWeek(Carbon::SUNDAY)->toDateString()),
            'days' => $days,
            // players in each faction (light, dark, chaos)
            'factionCounts' => collect([0, 1, 2])->mapWithKeys(fn (int $f) => [$f => $players->where('faction_id', $f)->count()]),
            'older' => War::query()->where('game_date', '<', $first->toDateString())->orderByDesc('game_time')->first(),
            'newer' => War::query()->where('game_date', '>', $end->toDateString())->orderBy('game_time')->first(),
            'payload' => [
                'winner' => $war->winner_faction,
                'players' => $players->map(fn (WarPlayer $p) => [
                    'id' => $p->character_id,
                    'name' => $p->name,
                    'guild' => $p->guild_id,
                    'faction' => $p->faction_id,
                    'cls' => $p->class_id,
                    ...$p->only(['score', 'offense', 'support', 'kills', 'deaths', 'assists', 'bases', 'tanking']),
                ])->values(),
                'guilds' => $guildIds->mapWithKeys(fn (int $id) => [$id => [
                    'name' => $names[$id] ?? null,
                    'emblem' => is_file(public_path("images/war/guilds/{$id}.webp")) ? asset("images/war/guilds/{$id}.webp") : null,
                ]]),
                'playerBase' => url('/war/player'),
                'week' => $war->game_date->copy()->startOfWeek(Carbon::SUNDAY)->toDateString(),
                'labels' => [
                    'noGuild' => __('war.no_guild'),
                    'guild' => __('war.guild_id'),
                ],
            ],
        ]);
    }
}
