<?php

namespace App\Wars;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

// Reads the war script's export files (wos-war-offense, format 1) into the wars and war_players tables
class WarImporter
{
    public const GAME_TIMEZONE = '+03:00';

    // names used in database/data/wars/winners.php
    public const FACTIONS = ['light' => 0, 'dark' => 1, 'chaos' => 2];

    public const COLUMNS = ['charId', 'name', 'guildId', 'guildName', 'factionId', 'classId',
        'score', 'offense', 'support', 'kills', 'deaths', 'assists', 'bases', 'tanking'];

    // Every export merged into one list: a war seen twice keeps the copy with more rows, later winners win
    public function merge(array $exports): array
    {
        $wars = [];
        $winners = [];

        foreach ($exports as $export) {
            $this->check($export);
            $columns = array_flip($export['rowFormat']);

            foreach ($export['wars'] as $war) {
                $id = (int) $war['id'];
                $rows = array_map(fn (array $row) => array_combine(self::COLUMNS, array_map(fn (string $name) => $row[$columns[$name]], self::COLUMNS)), $war['rows']);
                if (! isset($wars[$id]) || count($rows) > count($wars[$id]['rows'])) {
                    $wars[$id] = ['id' => $id, 'start' => $war['start'], 'total' => (int) $war['total'], 'rows' => $rows];
                }
            }

            foreach ($export['winners'] ?? [] as $id => $faction) {
                $winners[(int) $id] = (int) $faction;
            }
        }

        ksort($wars);

        return ['wars' => $wars, 'winners' => $winners];
    }

    // a war's game date and hour (KSA), e.g. 2026-11-29-23: its page address and its file name
    public static function slug(string $start): string
    {
        return Carbon::parse($start)->setTimezone(self::GAME_TIMEZONE)->format('Y-m-d-H');
    }

    // $winners: [slug => light / dark / chaos] from winners.php, over the winners inside the exports
    public function import(array $exports, array $winners = []): void
    {
        $merged = $this->merge($exports);

        // guild ids that have a name in at least one war, a guild that never has one counts as no guild
        $named = [];
        foreach ($merged['wars'] as $war) {
            foreach ($war['rows'] as $row) {
                if ($row['guildId'] >= 0 && $row['guildName'] !== '') {
                    $named[$row['guildId']] = true;
                }
            }
        }

        foreach ($merged['wars'] as $id => $war) {
            $time = Carbon::parse($war['start'])->setTimezone(self::GAME_TIMEZONE);
            $slug = $time->format('Y-m-d-H');
            if (isset($winners[$slug]) && ! isset(self::FACTIONS[$winners[$slug]])) {
                throw new InvalidArgumentException("Unknown winner '{$winners[$slug]}' for {$slug} (light, dark or chaos).");
            }
            DB::table('wars')->insert([
                'id' => $id,
                'slug' => $slug,
                'game_time' => $time->format('Y-m-d H:i:s'),
                'game_date' => $time->toDateString(),
                'total_players' => $war['total'],
                'winner_faction' => isset($winners[$slug]) ? self::FACTIONS[$winners[$slug]] : ($merged['winners'][$id] ?? null),
            ]);

            $seen = [];
            $players = [];
            foreach ($war['rows'] as $position => $row) {
                if (isset($seen[$row['charId']])) {
                    continue;
                }
                $seen[$row['charId']] = true;
                $players[] = [
                    'war_id' => $id,
                    'character_id' => $row['charId'],
                    'name' => $row['name'],
                    'guild_id' => isset($named[$row['guildId']]) ? $row['guildId'] : null,
                    'guild_name' => $row['guildName'] === '' ? null : $row['guildName'],
                    'faction_id' => $row['factionId'],
                    'class_id' => $row['classId'],
                    'position' => $position + 1,
                    'score' => $row['offense'] + $row['support'],
                    'offense' => $row['offense'],
                    'support' => $row['support'],
                    'kills' => $row['kills'],
                    'deaths' => $row['deaths'],
                    'assists' => $row['assists'],
                    'bases' => $row['bases'],
                    'tanking' => $row['tanking'],
                ];
            }

            foreach (array_chunk($players, 50) as $chunk) {
                DB::table('war_players')->insert($chunk);
            }
        }
    }

    private function check(mixed $export): void
    {
        $valid = is_array($export)
            && ($export['app'] ?? null) === 'wos-war-offense'
            && ($export['format'] ?? null) === 1
            && is_array($export['wars'] ?? null)
            && is_array($export['rowFormat'] ?? null)
            && array_diff(self::COLUMNS, $export['rowFormat']) === [];

        if (! $valid) {
            throw new InvalidArgumentException('Not a war export (wos-war-offense, format 1).');
        }
    }
}
