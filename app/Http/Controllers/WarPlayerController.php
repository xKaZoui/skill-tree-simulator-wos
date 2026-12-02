<?php

namespace App\Http\Controllers;

use App\Models\War;
use App\Models\WarPlayer;
use App\Wars\WarTime;
use App\Wars\WeekStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WarPlayerController extends Controller
{
    private const STATS = ['score', 'offense', 'support', 'average', 'kills', 'deaths', 'assists', 'tanking', 'bases'];

    // One player's week (their latest week when no date) with totals with their rank among everyone, then each war
    public function __invoke(int $character, ?string $week = null): View|RedirectResponse
    {
        // every week this player played, newest first
        $weeks = WarPlayer::query()->where('character_id', $character)->with('war')->get()
            ->map(fn (WarPlayer $row) => $row->war->game_date->copy()->startOfWeek(Carbon::SUNDAY)->toDateString())
            ->unique()->sortDesc()->values();
        abort_if($weeks->isEmpty(), 404);

        try {
            $sunday = Carbon::parse($week ?? $weeks->first())->startOfWeek(Carbon::SUNDAY);
        } catch (\Throwable) {
            abort(404);
        }
        if ($week !== null && $sunday->toDateString() !== $week) {
            return redirect()->route('war.player', [$character, $sunday->toDateString()]);
        }

        $locale = app()->getLocale();
        $range = fn (Carbon $s) => $s->locale($locale)->translatedFormat('j F').' – '.$s->copy()->addDays(6)->locale($locale)->translatedFormat('j F');

        $stats = new WeekStats($sunday);
        $everyone = $stats->players();
        $me = $everyone->firstWhere('id', $character);
        $name = $me['name'] ?? WarPlayer::query()->where('character_id', $character)->orderByDesc('war_id')->value('name');

        // best war in all the data we have (the earliest one on a tie)
        $ever = WarPlayer::query()->where('character_id', $character)->with('war')->orderByDesc('score')->orderBy('war_id')->first();
        $everWar = WarPlayer::query()->where('war_id', $ever->war_id);

        $data = [
            'ever' => [
                'war' => $ever->war,
                'row' => $ever,
                'score' => $ever->score,
                'rank' => 1 + (clone $everWar)->where('score', '>', $ever->score)->count(),
                'players' => (clone $everWar)->count(),
                // MVP of that war is best score of the winning faction
                'mvp' => $ever->war->winner_faction !== null && $ever->faction_id === $ever->war->winner_faction && $ever->score > 0
                    && $ever->score === (int) (clone $everWar)->where('faction_id', $ever->war->winner_faction)->max('score'),
            ],
            'title' => $name.' · '.__('war.player.title'),
            'name' => $name,
            'character' => $character,
            'stats' => $stats,
            'me' => $me,
            'range' => $range($sunday),
            'short' => fn (War $war) => WarTime::shortLabel($war),
            'weeks' => $weeks->map(fn (string $s) => [
                'url' => route('war.player', [$character, $s]),
                'label' => $range(Carbon::parse($s)),
                'current' => $s === $sunday->toDateString(),
            ]),
            'emblem' => fn (?int $id) => $id !== null && is_file(public_path("images/war/guilds/{$id}.webp")) ? asset("images/war/guilds/{$id}.webp") : null,
            'warUrl' => route('war', ($stats->wars->last() ?? War::query()->orderByDesc('game_time')->first())->slug),
            'weekUrl' => route('war.week', $sunday->toDateString()),
        ];

        if ($me === null) {
            return view('war.player', $data);
        }

        // rank among everyone
        $rank = fn (string $stat, ?Collection $among = null) => 1 + ($among ?? $everyone)->where($stat, '>', $me[$stat])->count();
        $mvps = $stats->mvpCounts();
        $myMvps = $mvps[$character] ?? 0;
        $sameFaction = $everyone->where('faction', $me['faction']);
        $sameClass = $everyone->where('cls', $me['cls']);
        $wars = $stats->warsOf($character);
        $best = $wars->sortByDesc(fn (array $w) => $w['row']->score)->first();
        // performance: ranked only among players with enough wars (attack share is a playstyle, not ranked)
        $ranked = $everyone->whereNotNull('kda');

        return view('war.player', $data + [
            'tiles' => [
                'overall' => ['rank' => $rank('score'), 'of' => $everyone->count(), 'faction' => $rank('score', $sameFaction)],
                'class' => ['rank' => $rank('score', $sameClass), 'of' => $sameClass->count()],
                'mvps' => ['value' => $myMvps, 'rank' => 1 + $mvps->filter(fn (int $count) => $count > $myMvps)->count()],
                'wars' => ['value' => $me['wars'], 'of' => $stats->wars->count(), 'rank' => $rank('wars')],
                'stats' => collect(self::STATS)->mapWithKeys(fn (string $stat) => [$stat => ['value' => $me[$stat], 'rank' => $rank($stat)]]),
            ],
            'performance' => $me['kda'] === null ? null : [
                'of' => $ranked->count(),
                'stats' => collect(WeekStats::PERFORMANCE)->mapWithKeys(fn (string $stat) => [$stat => [
                    'value' => WeekStats::format($me[$stat], $stat),
                    'rank' => $stat === 'attack_share' ? null : $rank($stat, $ranked),
                    'detail' => WeekStats::detail($me, $stat),
                ]]),
            ],
            'wars' => $wars,
            // rows for the table you can rank by any column
            'warRows' => $wars->map(fn (array $w) => [
                'id' => $w['war']->id,
                'time' => $w['war']->id,
                'url' => route('war', $w['war']->slug),
                'short' => WarTime::shortLabel($w['war']),
                'faction' => $w['row']->faction_id,
                'rank' => $w['rank'],
                'players' => $w['players'],
                'mvp' => $w['mvp'],
                'best' => $w['war']->id === $best['war']->id,
                ...$w['row']->only(['score', 'offense', 'support', 'kills', 'deaths', 'assists', 'bases', 'tanking']),
            ])->values(),
            'best' => $best,
            'max' => max(1, $wars->max(fn (array $w) => $w['row']->score)),
        ]);
    }
}
