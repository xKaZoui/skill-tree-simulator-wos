<?php

use App\Wars\WarImporter;

// a throwaway folder per test, so the real database/data/wars is never touched
beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/wars-'.uniqid();
    mkdir($this->dir);
    $this->export = function (array $wars, array $winners = []) {
        $file = $this->dir.'/export-'.uniqid().'.json';
        file_put_contents($file, json_encode([
            'app' => 'wos-war-offense', 'format' => 1, 'rowFormat' => WarImporter::COLUMNS, 'wars' => $wars, 'winners' => $winners,
        ]));

        return $file;
    };
    $this->row = fn (int $id) => [$id, "P{$id}", -1, '', 0, 1, 0, 10, 5, 1, 0, 0, 0, 0];
});

afterEach(function () {
    array_map('unlink', glob($this->dir.'/*'));
    rmdir($this->dir);
});

it('saves one file per war and asks the missing winners', function () {
    $file = ($this->export)([['id' => 1795971600000, 'start' => '2026-11-29T20:00:00+03:00', 'total' => 2, 'rows' => [($this->row)(1), ($this->row)(2)]]]);

    $this->artisan('wars:add', ['files' => [$file], '--dir' => $this->dir])
        ->expectsChoice('Winner of 2026-11-29 20:00?', 'chaos', ['light', 'dark', 'chaos', 'skip'])
        ->assertSuccessful();

    $saved = json_decode(file_get_contents($this->dir.'/2026-11-29-20.json'), true);
    expect((new WarImporter)->merge([$saved])['wars'][1795971600000]['rows'])->toHaveCount(2)
        ->and(require $this->dir.'/winners.php')->toBe(['2026-11-29-20' => 'chaos']);
});

it('keeps the copy with more players and the winners already set', function () {
    $war = fn (int $players) => ['id' => 1795971600000, 'start' => '2026-11-29T20:00:00+03:00', 'total' => 3, 'rows' => array_map($this->row, range(1, $players))];

    $this->artisan('wars:add', ['files' => [($this->export)([$war(3)], [1795971600000 => 0])], '--dir' => $this->dir])->assertSuccessful();
    $this->artisan('wars:add', ['files' => [($this->export)([$war(2)])], '--dir' => $this->dir])->assertSuccessful();

    $saved = json_decode(file_get_contents($this->dir.'/2026-11-29-20.json'), true);
    expect($saved['wars'][0]['rows'])->toHaveCount(3)
        ->and(require $this->dir.'/winners.php')->toBe(['2026-11-29-20' => 'light']);
});
