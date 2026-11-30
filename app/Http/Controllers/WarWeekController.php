<?php

namespace App\Http\Controllers;

use App\Models\War;
use App\Wars\WarImporter;
use App\Wars\WarTime;
use App\Wars\WeekStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class WarWeekController extends Controller
{
    // One week of wars (the latest war's week when no date)
    public function __invoke(?string $date = null): View|RedirectResponse
    {
        $latest = War::query()->orderByDesc('game_time')->firstOrFail();
        try {
            $sunday = ($date === null ? $latest->game_date->copy() : Carbon::parse($date))->startOfWeek(Carbon::SUNDAY);
        } catch (\Throwable) {
            abort(404);
        }

        if ($date !== null && $sunday->toDateString() !== $date) {
            return redirect()->route('war.week', $sunday->toDateString());
        }

        $stats = new WeekStats($sunday);
        $locale = app()->getLocale();
        $range = fn (Carbon $s) => $s->locale($locale)->translatedFormat('j F').' – '.$s->copy()->addDays(6)->locale($locale)->translatedFormat('j F');

        // every week that has wars, newest first
        $weeks = War::query()->pluck('game_date')
            ->map(fn ($d) => Carbon::parse($d)->startOfWeek(Carbon::SUNDAY)->toDateString())
            ->unique()->sortDesc()->values()
            ->map(fn (string $s) => ['url' => route('war.week', $s), 'label' => $range(Carbon::parse($s)), 'current' => $s === $sunday->toDateString()]);

        $players = $stats->ranked();
        $emblem = fn (?int $id) => $id !== null && is_file(public_path("images/war/guilds/{$id}.webp")) ? asset("images/war/guilds/{$id}.webp") : null;
        $byDay = $stats->wars->groupBy(fn (War $war) => $war->game_date->toDateString());

        return view('war.week', [
            'title' => __('war.week.title'),
            'stats' => $stats,
            'range' => $range($sunday),
            'weeks' => $weeks,
            'short' => fn (War $war) => WarTime::shortLabel($war),
            // Sunday to Saturday, each with its wars
            'days' => collect(range(0, 6))->map(function (int $offset) use ($sunday, $byDay, $locale) {
                $date = $sunday->copy()->addDays($offset);

                return [
                    'name' => $date->locale($locale)->translatedFormat('l'),
                    'date' => $date->locale($locale)->translatedFormat('j F'),
                    'wars' => ($byDay[$date->toDateString()] ?? collect())->map(fn (War $war) => [
                        'url' => route('war', $war->slug),
                        'time' => WarTime::time($war->game_time),
                        'players' => $war->total_players,
                        'winner' => $war->winner_faction,
                    ])->values(),
                ];
            }),
            'wins' => $stats->factionWins(),
            'mvps' => $stats->mvps(),
            'playerWars' => $stats->topPlayerWars(),
            'guildWars' => $stats->topGuildWars(),
            'players' => $players,
            // rows for the tables you can rank by any column
            'playerRows' => $players->map(fn (array $p) => [...$p, 'emblem' => $emblem($p['guild'])])->values(),
            'guildRows' => $stats->guilds()->map(fn (array $g) => [
                ...$g,
                'emblem' => $emblem($g['id']),
                'best_score' => $g['best']['score'] ?? 0,
                'best' => $g['best'] ? [
                    'score' => $g['best']['score'],
                    'players' => $g['best']['players'],
                    'short' => WarTime::shortLabel($g['best']['war']),
                    'url' => route('war', $g['best']['war']->slug).'#guilds',
                ] : null,
            ])->values(),
            // top 5 of each class and of each faction
            'classes' => collect([1, 2, 3])->map(fn (int $cls) => [
                'icon' => asset("images/war/classes/{$cls}.webp"),
                'title' => __('war.week.classes')[$cls],
                'colour' => '',
                'count' => $players->where('cls', $cls)->count(),
                'top' => $stats->ranked($cls)->take(5),
            ]),
            'factions' => collect([0, 1, 2])->map(fn (int $faction) => [
                'icon' => asset("images/war/factions/icon-{$faction}.webp"),
                'title' => __('war.factions')[$faction],
                'colour' => ['text-faction-light', 'text-faction-dark', 'text-faction-chaos'][$faction],
                'count' => $players->where('faction', $faction)->count(),
                'top' => $stats->ranked(null, $faction)->take(5),
            ]),
            'emblem' => $emblem,
            // the war tab goes to this week's latest war
            'warUrl' => route('war', $stats->wars->last()?->slug ?? $latest->slug),
        ]);
    }
}
