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
        ->assertViewHas('players', fn ($players) => $players->first()['name'] === 'Igris' && $players->first()['score'] === 13214 && $players->first()['rank'] === 1);
});

it('shows a week without wars', function () {
    $this->get('/war/week/2026-12-06')
        ->assertOk()
        ->assertViewHas('stats', fn (WeekStats $stats) => $stats->wars->isEmpty());
});
