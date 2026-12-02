<?php

use App\Wars\WeekStats;

beforeEach(function () {
    $this->withoutVite();
});

it('shows the week of the latest war on /war/week', function () {
    $this->get('/war/week')
        ->assertOk()
        ->assertViewHas('stats', fn (WeekStats $stats) => $stats->sunday->toDateString() === '2026-11-29');
});

it('sends any day to the Sunday of its week', function () {
    $this->get('/war/week/2026-11-25')->assertRedirect('/war/week/2026-11-22');
});

it('adds up a week of wars', function () {
    $this->get('/war/week/2026-11-22')
        ->assertOk()
        ->assertViewHas('stats', fn (WeekStats $stats) => $stats->wars->count() === 21)
        ->assertViewHas('wins', fn (array $wins) => $wins['wins'] === [0 => 10, 1 => 0, 2 => 11] && $wins['none'] === 0)
        ->assertViewHas('mvps', fn ($mvps) => $mvps->first()['name'] === 'Igris' && $mvps->first()['mvps'] === 9)
        ->assertViewHas('players', fn ($players) => $players->first()['name'] === 'Igris' && $players->first()['score'] === 13214 && $players->first()['rank'] === 1)
        // best of each class and each faction, Igris tops both mages and light
        ->assertViewHas('leaders', fn ($leaders) => $leaders->count() === 6
            && $leaders[2]['player']['name'] === 'Igris' && $leaders[3]['player']['name'] === 'Igris' && $leaders[3]['filter'] === [0, null]);
});

it('shows a week without wars', function () {
    $this->get('/war/week/2026-12-06')
        ->assertOk()
        ->assertViewHas('stats', fn (WeekStats $stats) => $stats->wars->isEmpty());
});

it('works out the advanced stats only for players with enough wars', function () {
    $players = (new WeekStats(\Illuminate\Support\Carbon::parse('2026-11-22')))->players();
    $few = $players->firstWhere(fn ($p) => $p['wars'] < WeekStats::MIN_WARS);
    $igris = $players->firstWhere('name', 'Igris');

    expect($few['kda'])->toBeNull()
        ->and($igris['kda'])->toBe(round(($igris['kills'] + $igris['assists']) / max(1, $igris['deaths']), 2))
        ->and($igris['win_rate'])->toBeBetween(0, 100)
        ->and($igris['mvp_rate'])->toBe((int) round(100 * 9 / $igris['wars']));
});

// a made-up week (no saved wars there) to check the advanced stats edge cases
function fakeWar(int $day, ?int $winner, array $players): void
{
    $time = \Illuminate\Support\Carbon::parse('2027-01-03 20:00:00')->addDays($day);
    $war = \App\Models\War::create(['id' => $time->getTimestampMs(), 'slug' => $time->format('Y-m-d-H'), 'game_time' => $time, 'game_date' => $time->toDateString(), 'total_players' => count($players), 'winner_faction' => $winner]);
    foreach ($players as $i => [$id, $faction, $offense, $support, $kills, $deaths, $assists, $bases, $tanking]) {
        $war->players()->create(['character_id' => $id, 'name' => "P{$id}", 'guild_id' => null, 'guild_name' => null, 'faction_id' => $faction, 'class_id' => 1, 'position' => $i + 1,
            'score' => $offense + $support, 'offense' => $offense, 'support' => $support, 'kills' => $kills, 'deaths' => $deaths, 'assists' => $assists, 'bases' => $bases, 'tanking' => $tanking]);
    }
}

it('handles the advanced stats edge cases', function () {
    // id, faction, offense, support, kills, deaths, assists, bases, tanking
    fakeWar(0, 0, [[1, 0, 100, 300, 2, 0, 3, 1, 50], [2, 0, 100, 0, 3, 2, 0, 0, 0], [3, 1, 500, 500, 9, 1, 0, 0, 0], [4, 0, 0, 0, 0, 0, 0, 0, 0]]);
    fakeWar(1, 1, [[1, 0, 0, 0, 0, 0, 0, 0, 0], [2, 0, 0, 0, 0, 0, 0, 0, 0], [3, 1, 10, 0, 0, 0, 0, 0, 0], [4, 0, 0, 0, 0, 0, 0, 0, 0]]);
    fakeWar(2, null, [[1, 0, 0, 100, 0, 0, 0, 2, 10], [2, 0, 50, 0, 0, 0, 0, 0, 0], [4, 0, 0, 0, 0, 0, 0, 0, 0]]);

    $players = (new WeekStats(\Illuminate\Support\Carbon::parse('2027-01-03')))->players()->keyBy('id');
    [$healer, $fighter, $few, $idle] = [$players[1], $players[2], $players[3], $players[4]];

    // the healer: 500 of the 650 light points in their wars, all 400 light support, kills + assists 5 of the 5 light kills
    expect($healer['score_share'])->toBe(round(100 * 500 / 650, 1))
        ->and($healer['support_share'])->toEqual(100)
        ->and($healer['kill_share'])->toEqual(100)
        // 0 deaths counts as 1
        ->and($healer['kda'])->toEqual(5)
        ->and($healer['tank_death'])->toEqual(60)
        // won 1 of the 2 wars that have a winner (the third has none), MVP of the first only
        ->and($healer['win_rate'])->toBe(50)
        ->and($healer['mvp_rate'])->toBe(33)
        ->and($healer['bases_war'])->toEqual(1)
        ->and($healer['attack_share'])->toBe(20)
        // the numbers behind them, for the tooltips
        ->and([$healer['team_score'], $healer['team_support'], $healer['team_kills'], $healer['won'], $healer['decided'], $healer['mvps']])->toBe([650, 400, 5, 1, 2, 1]);

    // no support at all: 0% support share, not an error
    expect($fighter['support_share'])->toEqual(0)
        ->and($fighter['attack_share'])->toBe(100)
        ->and($fighter['kill_share'])->toEqual(60);

    // fewer than MIN_WARS: no ratios
    expect($few['wars'])->toBe(2)
        ->and($few['score_share'])->toBeNull()
        ->and($few['win_rate'])->toBeNull();

    // played but did nothing: shares 0, attack share 0, no division by zero
    expect($idle['score_share'])->toEqual(0)
        ->and($idle['attack_share'])->toBe(0)
        ->and($idle['kda'])->toEqual(0);
});
