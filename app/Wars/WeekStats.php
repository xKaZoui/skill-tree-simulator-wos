<?php

namespace App\Wars;

use App\Models\War;
use App\Models\WarPlayer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Totals of one week of wars (Sunday to Saturday)
// Faction wins, MVPs, guilds, best single wars, players
class WeekStats
{
    public const MAX_WARS = 22;

    private const SUMS = ['score', 'offense', 'support', 'kills', 'deaths', 'assists', 'bases', 'tanking'];

    // ratios (advanced stats) only count for players with at least this many wars
    public const MIN_WARS = 3;

    public Collection $wars;

    private Collection $rows;

    private Collection $names;

    public function __construct(public Carbon $sunday)
    {
        $this->wars = War::query()
            ->whereBetween('game_date', [$sunday->toDateString(), $sunday->copy()->addDays(6)->toDateString()])
            ->orderBy('game_time')
            ->get()
            ->keyBy('id');

        $this->rows = WarPlayer::query()->whereIn('war_id', $this->wars->keys())->orderBy('war_id')->get();

        // a guild's name from any war when a row doesn't have it
        $this->names = WarPlayer::query()
            ->whereIn('guild_id', $this->rows->pluck('guild_id')->filter()->unique())
            ->whereNotNull('guild_name')
            ->orderBy('war_id')
            ->pluck('guild_name', 'guild_id');
    }

    public function guildName(?int $id): string
    {
        if ($id === null) {
            return __('war.no_guild');
        }

        return $this->names[$id] ?? __('war.guild_id', ['id' => $id]);
    }

    public function factionWins(): array
    {
        $wins = [0 => 0, 1 => 0, 2 => 0];
        $none = 0;
        foreach ($this->wars as $war) {
            $war->winner_faction === null ? $none++ : $wins[$war->winner_faction]++;
        }

        return ['wins' => $wins, 'none' => $none];
    }

    public function mvpCounts(): Collection
    {
        $counts = collect();
        foreach ($this->rows->groupBy('war_id') as $warId => $rows) {
            $winner = $this->wars[$warId]->winner_faction;
            if ($winner === null) {
                continue;
            }
            $team = $rows->where('faction_id', $winner);
            $best = $team->max('score');
            if (! $best) {
                continue;
            }
            foreach ($team->where('score', $best) as $row) {
                $counts[$row->character_id] = ($counts[$row->character_id] ?? 0) + 1;
            }
        }

        return $counts->sortDesc();
    }

    public function mvps(): Collection
    {
        $players = $this->players()->keyBy('id');

        return $this->mvpCounts()->map(fn (int $count, int $id) => [...$players[$id], 'mvps' => $count])->values();
    }

    // one player's wars of the week
    public function warsOf(int $character): Collection
    {
        return $this->rows->where('character_id', $character)->values()->map(function (WarPlayer $row) {
            $war = $this->rows->where('war_id', $row->war_id);
            $winner = $this->wars[$row->war_id]->winner_faction;

            return [
                'war' => $this->wars[$row->war_id],
                'row' => $row,
                'rank' => 1 + $war->where('score', '>', $row->score)->count(),
                'players' => $war->count(),
                'mvp' => $winner !== null && $row->faction_id === $winner && $row->score > 0
                    && $row->score === $war->where('faction_id', $winner)->max('score'),
            ];
        });
    }

    // one entry per player (charId)
    // Sums of the week, name / faction / guild / class from their latest war
    public function players(): Collection
    {
        // kills, points and support of each faction in each war, for the shares
        $teams = $this->rows->groupBy(fn ($row) => $row->war_id.'-'.$row->faction_id)
            ->map(fn (Collection $team) => ['kills' => $team->sum('kills'), 'score' => $team->sum('score'), 'support' => $team->sum('support')]);
        $mvps = $this->mvpCounts();

        return $this->rows->groupBy('character_id')->map(function (Collection $rows, int $id) use ($teams, $mvps) {
            $last = $rows->last();
            $player = [
                'id' => $id,
                'name' => $last->name,
                'faction' => $last->faction_id,
                'cls' => $last->class_id,
                'guild' => $last->guild_id,
                'guild_name' => $this->guildName($last->guild_id),
                'wars' => $rows->count(),
            ];
            foreach (self::SUMS as $stat) {
                $player[$stat] = $rows->sum($stat);
            }
            $player['average'] = round($player['score'] / $player['wars'], 1);

            // advanced stats (0 deaths counts as 1), null below MIN_WARS
            $enough = $player['wars'] >= self::MIN_WARS;
            $lives = max(1, $player['deaths']);
            $decided = $rows->filter(fn ($row) => $this->wars[$row->war_id]->winner_faction !== null);
            $won = $decided->filter(fn ($row) => (int) $this->wars[$row->war_id]->winner_faction === (int) $row->faction_id)->count();
            // the player's share of what their faction did in the wars they played (0 when the faction had none)
            $team = fn (string $stat) => $rows->sum(fn ($row) => $teams[$row->war_id.'-'.$row->faction_id][$stat]);
            $share = fn (int $part, string $stat) => $team($stat) > 0 ? round(100 * $part / $team($stat), 1) : 0;
            $player += [
                'kda' => $enough ? round(($player['kills'] + $player['assists']) / $lives, 2) : null,
                'score_share' => $enough ? $share($player['score'], 'score') : null,
                'support_share' => $enough ? $share($player['support'], 'support') : null,
                'kill_share' => $enough ? $share($player['kills'] + $player['assists'], 'kills') : null,
                'tank_death' => $enough ? round($player['tanking'] / $lives, 1) : null,
                'score_death' => $enough ? round($player['score'] / $lives, 1) : null,
                'win_rate' => $enough && $decided->isNotEmpty() ? (int) round(100 * $won / $decided->count()) : null,
                'mvp_rate' => $enough ? (int) round(100 * ($mvps[$id] ?? 0) / $player['wars']) : null,
                'bases_war' => $enough ? round($player['bases'] / $player['wars'], 2) : null,
                'attack_share' => $enough ? ($player['score'] > 0 ? (int) round(100 * $player['offense'] / $player['score']) : 0) : null,
                // what the ratios are made of, for the tooltips
                'team_score' => $team('score'),
                'team_support' => $team('support'),
                'team_kills' => $team('kills'),
                'decided' => $decided->count(),
                'won' => $won,
                'mvps' => $mvps[$id] ?? 0,
            ];

            return $player;
        })->values();
    }

    // players by weekly score, ties share a rank
    public function ranked(?int $cls = null, ?int $faction = null): Collection
    {
        $players = $this->players()
            ->when($cls, fn ($list) => $list->where('cls', $cls))
            ->when($faction !== null, fn ($list) => $list->where('faction', $faction))
            ->sortByDesc('score')->values();

        return $players->map(fn (array $p) => [...$p, 'rank' => 1 + $players->where('score', '>', $p['score'])->count()]);
    }

    // per guild (as it was in each war)
    // Wars, players, sums, and its best single war
    public function guilds(): Collection
    {
        return $this->rows->whereNotNull('guild_id')->groupBy('guild_id')->map(function (Collection $rows) {
            $id = $rows->first()->guild_id;
            $best = $rows->groupBy('war_id')
                ->map(fn (Collection $war, int $warId) => ['war' => $this->wars[$warId], 'score' => $war->sum('score'), 'players' => $war->count()])
                ->sortByDesc('score')
                ->first();
            $guild = [
                'id' => $id,
                'name' => $this->guildName($id),
                'wars' => $rows->pluck('war_id')->unique()->count(),
                'players' => $rows->pluck('character_id')->unique()->count(),
                'best' => $id === null ? null : $best,
            ];
            foreach (self::SUMS as $stat) {
                $guild[$stat] = $rows->sum($stat);
            }

            return $guild;
        })->sortByDesc('score')->values();
    }

    // Best single-player wars of the week
    public function topPlayerWars(int $limit = 5): Collection
    {
        return $this->rows->sortByDesc('score')->take($limit)->values()->map(fn (WarPlayer $row) => [
            'id' => $row->character_id,
            'name' => $row->name,
            'faction' => $row->faction_id,
            'guild' => $row->guild_id,
            'guild_name' => $this->guildName($row->guild_id),
            'score' => $row->score,
            'offense' => $row->offense,
            'support' => $row->support,
            'war' => $this->wars[$row->war_id],
        ]);
    }

    // Best single-guild wars of the week
    public function topGuildWars(int $limit = 5): Collection
    {
        return $this->rows->whereNotNull('guild_id')
            ->groupBy(fn (WarPlayer $row) => $row->war_id.'-'.$row->guild_id)
            ->map(fn (Collection $rows) => [
                'guild' => $rows->first()->guild_id,
                'guild_name' => $this->guildName($rows->first()->guild_id),
                'players' => $rows->count(),
                'score' => $rows->sum('score'),
                'offense' => $rows->sum('offense'),
                'support' => $rows->sum('support'),
                'war' => $this->wars[$rows->first()->war_id],
            ])
            ->sortByDesc('score')->take($limit)->values();
    }
}
