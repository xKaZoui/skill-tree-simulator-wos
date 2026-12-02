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
            // best player of each class, then of each faction (cards above the players table)
            'leaders' => collect([
                ...collect([1, 2, 3])->map(fn (int $cls) => [
                    'player' => $players->firstWhere('cls', $cls),
                    'title' => __('war.week.best_class')[$cls],
                    'icon' => asset("images/war/classes/{$cls}.webp"),
                    'filter' => [null, $cls],
                ]),
                ...collect([0, 1, 2])->map(fn (int $faction) => [
                    'player' => $players->firstWhere('faction', $faction),
                    'title' => __('war.week.best_in', ['faction' => __('war.factions')[$faction]]),
                    'icon' => asset("images/war/factions/icon-{$faction}.webp"),
                    'filter' => [$faction, null],
                ]),
            ])->whereNotNull('player')->values(),
            'emblem' => $emblem,
            // the war tab goes to this week's latest war
            'warUrl' => route('war', $stats->wars->last()?->slug ?? $latest->slug),
        ]);
    }
}
