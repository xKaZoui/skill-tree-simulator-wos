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
