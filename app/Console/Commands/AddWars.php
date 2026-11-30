<?php

namespace App\Console\Commands;

use App\Wars\WarImporter;
use Illuminate\Console\Command;

// Adds exports from the war export script to database/data/wars: one file per war, and asks the winners
class AddWars extends Command
{
    protected $signature = 'wars:add
        {files* : export files from the war export script}
        {--dir= : folder of the war files (default database/data/wars)}';

    protected $description = 'Add exported wars (one file per war) and set their winners';

    public function handle(): int
    {
        $dir = $this->option('dir') ?: database_path('data/wars');
        $exports = [];
        foreach ($this->argument('files') as $file) {
            if (! is_file($file)) {
                $this->error("File not found: {$file}");

                return self::FAILURE;
            }
            $exports[] = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        }
        $merged = (new WarImporter)->merge($exports);

        $winnersFile = "{$dir}/winners.php";
        $winners = is_file($winnersFile) ? require $winnersFile : [];
        $changed = [];

        foreach ($merged['wars'] as $id => $war) {
            $slug = WarImporter::slug($war['start']);
            $path = "{$dir}/{$slug}.json";
            $old = is_file($path) ? json_decode(file_get_contents($path), true) : null;
            $oldRows = $old ? count($old['wars'][0]['rows'] ?? []) : 0;

            // a war already saved keeps the copy with more players
            if (! $old || count($war['rows']) > $oldRows) {
                file_put_contents($path, $this->warFile($id, $war));
                $changed[$slug] = $old ? 'updated' : 'added';
            }

            // winners inside older exports go to winners.php too
            $name = array_search($merged['winners'][$id] ?? null, WarImporter::FACTIONS, true);
            if (! isset($winners[$slug]) && $name !== false) {
                $winners[$slug] = $name;
            }
        }

        if (! $changed) {
            $this->info('Nothing new: every war in the file is already saved.');
        }

        foreach (array_keys($changed) as $slug) {
            if (isset($winners[$slug])) {
                continue;
            }
            $answer = $this->choice("Winner of {$this->label($slug)}?", [...array_keys(WarImporter::FACTIONS), 'skip'], 3);
            if ($answer !== 'skip') {
                $winners[$slug] = $answer;
            }
        }

        ksort($winners);
        file_put_contents($winnersFile, $this->winnersFile($winners));

        if ($changed) {
            $this->table(['War', '', 'Winner'], array_map(
                fn (string $slug, string $what) => [$this->label($slug), $what, $winners[$slug] ?? '-'],
                array_keys($changed), $changed,
            ));
        }

        $missing = array_filter(array_keys($changed), fn (string $slug) => ! isset($winners[$slug]));
        if ($missing) {
            $this->warn(count($missing).' war(s) without a winner: you can add them later in '.$winnersFile);
        }

        if ($changed) {
            $this->line('');
            $this->line('Next:');
            $this->line('  php artisan migrate:fresh --seed');
            $this->line('  git add database/data/wars');
            $this->line('  git commit -m "Add wars '.$this->label(array_key_last($changed)).'"');
            $this->line('  git push && git push-wos');
        }

        return self::SUCCESS;
    }

    // 2026-11-29-23 → 2026-11-29 23:00
    private function label(string $slug): string
    {
        return substr($slug, 0, 10).' '.substr($slug, 11).':00';
    }

    // the same format as the script's exports, one player per line (short git diffs)
    private function warFile(int $id, array $war): string
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        $rows = implode(",\n    ", array_map(fn (array $row) => json_encode(array_values($row), $flags), $war['rows']));

        return "{\n"
            ."  \"app\": \"wos-war-offense\",\n"
            ."  \"format\": 1,\n"
            .'  "rowFormat": '.json_encode(WarImporter::COLUMNS, $flags).",\n"
            .'  "wars": [{"id": '.$id.', "start": '.json_encode($war['start'], $flags).', "total": '.$war['total'].", \"rows\": [\n"
            ."    {$rows}\n"
            ."  ]}]\n"
            ."}\n";
    }

    private function winnersFile(array $winners): string
    {
        $lines = implode('', array_map(fn (string $slug, string $faction) => "    '{$slug}' => '{$faction}',\n", array_keys($winners), $winners));

        return "<?php\n\n"
            ."// Winning faction of each war, set by hand (the game doesn't send it)\n"
            ."// war game date and hour (KSA) => light / dark / chaos; `php artisan wars:add` asks for new wars\n"
            ."return [\n{$lines}];\n";
    }
}
