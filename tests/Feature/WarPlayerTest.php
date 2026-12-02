<?php

beforeEach(function () {
    $this->withoutVite();
});

it('opens a player on their latest week', function () {
    $this->get('/war/player/17394')
        ->assertOk()
        ->assertViewHas('name', 'Mash')
        ->assertViewHas('stats', fn ($stats) => $stats->sunday->toDateString() === '2026-11-29');
});

it('ranks a player among everyone that week', function () {
    $igris = \App\Models\WarPlayer::query()->where('name', 'Igris')->value('character_id');

    $this->get("/war/player/{$igris}/2026-11-22")
        ->assertOk()
        ->assertViewHas('tiles', fn (array $tiles) => $tiles['overall']['rank'] === 1
            && $tiles['stats']['score']['value'] === 13214
            && $tiles['mvps']['value'] === 9 && $tiles['mvps']['rank'] === 1)
        ->assertViewHas('wars', fn ($wars) => $wars->count() === 15)
        ->assertViewHas('ever', fn (array $ever) => $ever['score'] === 1865 && $ever['rank'] === 1);
});

it('sends any day to the Sunday of its week', function () {
    $this->get('/war/player/17394/2026-11-25')->assertRedirect('/war/player/17394/2026-11-22');
});

it('returns 404 for a player who never played', function () {
    $this->get('/war/player/999999999')->assertNotFound();
});

it('shows the performance stats with their rank and what they are made of', function () {
    $igris = \App\Models\WarPlayer::query()->where('name', 'Igris')->value('character_id');

    $this->get("/war/player/{$igris}/2026-11-22")
        ->assertOk()
        ->assertViewHas('performance', fn (?array $performance) => $performance !== null
            && $performance['stats']->keys()->all() === \App\Wars\WeekStats::PERFORMANCE
            && $performance['stats']['mvp_rate']['value'] === '60%' && $performance['stats']['mvp_rate']['rank'] === 1
            && $performance['stats']['attack_share']['rank'] === null
            && str_contains($performance['stats']['mvp_rate']['detail'], '9'));
});

it('explains the performance stats instead of showing them for a player with too few wars', function () {
    $stats = new \App\Wars\WeekStats(\Illuminate\Support\Carbon::parse('2026-11-22'));
    $few = $stats->players()->firstWhere(fn ($p) => $p['wars'] < \App\Wars\WeekStats::MIN_WARS);

    $this->get("/war/player/{$few['id']}/2026-11-22")
        ->assertOk()
        ->assertViewHas('performance', null);
});

it('writes the performance numbers and their breakdown', function () {
    $player = ['wars' => 4, 'kills' => 12, 'assists' => 8, 'deaths' => 0, 'tanking' => 2150, 'decided' => 0, 'name' => 'X'];

    expect(\App\Wars\WeekStats::format(null, 'kda'))->toBe('-')
        ->and(\App\Wars\WeekStats::format(12.34, 'score_share'))->toBe('12.3%')
        ->and(\App\Wars\WeekStats::format(1234.56, 'tank_death'))->toBe('1,234.6')
        ->and(\App\Wars\WeekStats::format(2, 'kda'))->toBe('2.00')
        // 0 deaths counts as 1 and says so
        ->and(\App\Wars\WeekStats::detail($player, 'tank_death'))->toBe(trans('war.week.detail.tank_death', ['tanking' => '2,150', 'lives' => '1']).' '.trans('war.week.detail.zero_deaths'))
        ->and(\App\Wars\WeekStats::detail($player, 'win_rate'))->toBe(trans('war.week.detail.no_winner'))
        ->and(\App\Wars\WeekStats::detail(['wars' => 2] + $player, 'kda'))->toBe(trans('war.week.detail.few', ['wars' => 2, 'min' => 3]));
});
