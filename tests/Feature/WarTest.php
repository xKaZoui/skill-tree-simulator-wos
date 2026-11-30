<?php

use App\Models\War;
use App\Wars\WarImporter;

beforeEach(function () {
    $this->withoutVite();
});

function warExport(array $wars, array $winners = []): array
{
    return [
        'app' => 'wos-war-offense',
        'format' => 1,
        'rowFormat' => ['charId', 'name', 'guildId', 'guildName', 'factionId', 'classId', 'score', 'offense', 'support', 'kills', 'deaths', 'assists', 'bases', 'tanking'],
        'wars' => $wars,
        'winners' => $winners,
    ];
}

it('keeps the fuller copy of a war and the latest winner', function () {
    $row = fn (int $id) => [$id, "P{$id}", -1, '', 0, 1, 0, 10, 5, 1, 0, 0, 0, 0];
    $merged = (new WarImporter)->merge([
        warExport([['id' => 1, 'start' => '2026-11-22T20:00:00+03:00', 'total' => 2, 'rows' => [$row(1), $row(2)]]], [1 => 0]),
        warExport([['id' => 1, 'start' => '2026-11-22T20:00:00+03:00', 'total' => 2, 'rows' => [$row(1)]]], [1 => 2]),
    ]);

    expect($merged['wars'][1]['rows'])->toHaveCount(2)
        ->and($merged['winners'][1])->toBe(2);
});

it('counts a guild that never has a name as no guild', function () {
    $row = fn (int $id, int $guild, string $name) => [$id, "P{$id}", $guild, $name, 0, 1, 0, 10, 5, 1, 0, 0, 0, 0];
    \Illuminate\Support\Facades\DB::table('war_players')->delete();
    \Illuminate\Support\Facades\DB::table('wars')->delete();

    (new WarImporter)->import([warExport([
        ['id' => 1, 'start' => '2026-11-22T20:00:00+03:00', 'total' => 3, 'rows' => [$row(1, 10, 'Tyrants'), $row(2, 10, ''), $row(3, 423, '')]],
    ])]);

    expect(\App\Models\WarPlayer::query()->orderBy('character_id')->pluck('guild_id')->all())->toBe([10, 10, null]);
});

it('links a war to its page on the official leaderboard', function () {
    $war = War::query()->where('slug', '2026-11-24-20')->firstOrFail();

    expect($war->sourceUrl())->toBe('https://www.worldofsecrets.net/leaderboard/war/7?war=2026-11-24T20%3A00%3A00%2B03%3A00');
});

it('refuses a file that is not a war export', function () {
    (new WarImporter)->merge([['app' => 'something-else']]);
})->throws(InvalidArgumentException::class);

it('imports the exports in game time with score = offense + support', function () {
    $war = War::query()->where('slug', '2026-11-29-20')->firstOrFail();
    $mash = $war->players()->where('character_id', 17394)->firstOrFail();

    expect($war->game_time->format('Y-m-d H:i'))->toBe('2026-11-29 20:00')
        ->and($war->winner_faction)->toBe(0)
        ->and($mash->score)->toBe($mash->offense + $mash->support);
});

it('shows the latest war on /war', function () {
    // the newest war in the exports
    $latest = War::query()->orderByDesc('game_time')->firstOrFail();

    $this->get('/war')
        ->assertOk()
        ->assertViewHas('war', fn (War $war) => $war->is($latest))
        ->assertViewHas('payload', fn (array $payload) => count($payload['players']) === $latest->players()->count());
});

it('keeps the war pages out of the menu and search engines until they are public', function () {
    $response = $this->get('/war')->assertOk();

    if (War::PUBLIC) {
        $response->assertDontSee('<meta name="robots" content="noindex">', false);
    } else {
        $response->assertSee('<meta name="robots" content="noindex">', false);
        $this->get('/changelog')->assertOk()->assertDontSee('href="'.route('war').'"', false);
    }
});

it('calls the days today and yesterday by the real date in game time', function () {
    $labels = fn (string $key) => [trans($key, [], 'ar'), trans($key, [], 'en')];
    $latest = War::query()->orderByDesc('game_time')->firstOrFail()->game_date;

    // the day after the latest war, just after midnight in KSA (still the day before in UTC)
    $this->travelTo($latest->copy()->addDay()->setTime(0, 30)->shiftTimezone('+03:00'));
    $this->get('/war')->assertViewHas('days', fn ($days) => in_array($days->first()['label'], $labels('war.yesterday'), true));

    // a few days later, the latest war's day has a plain date
    $this->travelTo($latest->copy()->addDays(3)->setTime(12, 0)->shiftTimezone('+03:00'));
    $this->get('/war')->assertViewHas('days', fn ($days) => ! in_array($days->first()['label'], [...$labels('war.today'), ...$labels('war.yesterday')], true));
});

it('shows a war by its game date and hour', function () {
    $this->get('/war/2026-11-21-20')
        ->assertOk()
        ->assertViewHas('war', fn (War $war) => $war->slug === '2026-11-21-20');
});

it('returns 404 for a war that does not exist', function () {
    $this->get('/war/2020-01-01-20')->assertNotFound();
});
