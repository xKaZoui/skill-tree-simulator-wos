// One Flammio war

export const STATS = ['score', 'offense', 'support', 'kills', 'assists', 'deaths', 'bases', 'tanking'];
export const CLASSES = [1, 2, 3];

// Tailwind classes for each faction: 0 = light, 1 = dark, 2 = chaos
export const FACTION_STYLE = {
    0: { text: 'text-faction-light', bg: 'bg-faction-light', border: 'border-faction-light', tint: 'from-faction-light/14 via-faction-light/3', mark: 'faction-mark-0' },
    1: { text: 'text-faction-dark', bg: 'bg-faction-dark', border: 'border-faction-dark', tint: 'from-faction-dark/14 via-faction-dark/3', mark: 'faction-mark-1' },
    2: { text: 'text-faction-chaos', bg: 'bg-faction-chaos', border: 'border-faction-chaos', tint: 'from-faction-chaos/14 via-faction-chaos/3', mark: 'faction-mark-2' },
};

// Highest score first
export function sortByScore(players) {
    return [...players].sort((a, b) => b.score - a.score);
}

// Ties share a rank
export function ranks(players, stat = 'score') {
    return new Map(players.map((p) => [p.id, 1 + players.filter((q) => q[stat] > p[stat]).length]));
}

// Highest value of each stat and everyone who has it
export function highest(players) {
    return Object.fromEntries(STATS.map((stat) => {
        const value = Math.max(0, ...players.map((p) => p[stat]));
        return [stat, { value, ids: value > 0 ? players.filter((p) => p[stat] === value).map((p) => p.id) : [] }];
    }));
}

// Best score among the winning faction
export function mvp(players, winner) {
    if (winner === null || winner === undefined) return [];
    const team = players.filter((p) => p.faction === winner);
    const best = Math.max(0, ...team.map((p) => p.score));
    return best > 0 ? team.filter((p) => p.score === best).map((p) => p.id) : [];
}

// The ranked list for all players or one class
export function classView(players, cls) {
    const list = sortByScore(cls ? players.filter((p) => p.cls === cls) : players);
    const rank = ranks(list);
    const rows = list.map((p) => ({ ...p, rank: rank.get(p.id) }));
    return {
        rows,
        top: rows.slice(0, 3),
        rest: rows.slice(3),
        highest: highest(list),
        max: Math.max(1, ...list.map((p) => p.score)),
    };
}

// Totals per faction or guild, best player first, highest points first
export function groupTable(players, key) {
    const groups = new Map();
    for (const p of sortByScore(players)) {
        if (!groups.has(p[key])) groups.set(p[key], { key: p[key], players: [] });
        groups.get(p[key]).players.push(p);
    }
    return [...groups.values()].map((g) => {
        const sum = (stat) => g.players.reduce((total, p) => total + p[stat], 0);
        return {
            key: g.key,
            count: g.players.length,
            score: sum('score'), offense: sum('offense'), support: sum('support'),
            kills: sum('kills'), deaths: sum('deaths'), assists: sum('assists'),
            best: g.players[0],
        };
    }).sort((a, b) => b.score - a.score);
}

export function digits(rank) {
    return String(rank).split('');
}

export function warPage(payload) {
    const players = payload.players;
    const views = Object.fromEntries([0, ...CLASSES].map((c) => [c, classView(players, c)]));
    const overall = new Map(views[0].rows.map((p) => [p.id, p.rank]));
    const mvps = mvp(players, payload.winner);

    return {
        cls: 0,
        showBest: false,
        sections: typeof location !== 'undefined' && location.hash === '#guilds',
        factions: groupTable(players, 'faction'),
        // players without a guild aren't ranked as one
        guilds: groupTable(players.filter((p) => p.guild !== null), 'guild'),
        best: CLASSES.map((c) => ({ cls: c, player: views[c].rows[0] ?? null })),
        overallMax: views[0].max,

        get view() {
            return views[this.cls];
        },
        count(c) {
            return c ? players.filter((p) => p.cls === c).length : players.length;
        },
        overall(p) {
            return overall.get(p.id);
        },
        isMvp(p) {
            return mvps.includes(p.id);
        },
        gold(p, stat) {
            return this.view.highest[stat].ids.includes(p.id);
        },
        holders(stat) {
            const ids = this.view.highest[stat].ids;
            return this.view.rows.filter((p) => ids.includes(p.id));
        },
        // faction colours of a side card's holders (one = tinted card, several = neutral card with a split edge)
        holderFactions(stat) {
            return [...new Set(this.holders(stat).map((p) => p.faction))];
        },
        style(faction) {
            return FACTION_STYLE[faction] ?? FACTION_STYLE[0];
        },
        playerUrl(id) {
            return `${payload.playerBase}/${id}/${payload.week}`;
        },
        guildName(id) {
            if (id === null) return payload.labels.noGuild;
            return payload.guilds[id]?.name ?? payload.labels.guild.replace(':id', id);
        },
        emblem(id) {
            return id === null ? null : payload.guilds[id]?.emblem ?? null;
        },
        digits,
        percent(part, whole) {
            return whole > 0 ? `${(part / whole) * 100}%` : '0%';
        },
        number(value) {
            return value.toLocaleString('en-US');
        },
    };
}

// A table you can rank by any column
export function sortedRows(rows, key, desc = true, limit = null) {
    const sorted = [...rows].sort((a, b) => (desc ? b[key] - a[key] : a[key] - b[key]));
    return (limit ? sorted.slice(0, limit) : sorted).map((row) => ({
        ...row,
        pos: 1 + rows.filter((other) => (desc ? other[key] > row[key] : other[key] < row[key])).length,
    }));
}

// lowFirst: columns that start lowest first (time, rank in a war)
export function sortTable(rows, key = 'score', limit = null, lowFirst = []) {
    return {
        key,
        desc: !lowFirst.includes(key),
        sort(column) {
            this.desc = this.key === column ? !this.desc : !lowFirst.includes(column);
            this.key = column;
        },
        get list() {
            return sortedRows(rows, this.key, this.desc, limit);
        },
        get max() {
            return Math.max(1, ...rows.map((row) => row.score));
        },
        percent(part, whole) {
            return whole > 0 ? `${(part / whole) * 100}%` : '0%';
        },
        number(value) {
            return value.toLocaleString('en-US');
        },
    };
}

// Scroll a row of chips sideways so its selected one (aria-current / aria-pressed) sits in the middle
export function centerCurrent(box) {
    const item = box.querySelector('[aria-current="page"], [aria-pressed="true"]');
    if (!item) return;
    const boxRect = box.getBoundingClientRect();
    const itemRect = item.getBoundingClientRect();
    box.scrollLeft += (itemRect.left + itemRect.width / 2) - (boxRect.left + boxRect.width / 2);
}

// Players whose name starts with the text first, then the ones that contain it
export function searchPlayers(list, query, limit = 8) {
    const text = query.trim().toLowerCase();
    if (!text) return [];
    const starts = list.filter((p) => p.name.toLowerCase().startsWith(text));
    const contains = list.filter((p) => !p.name.toLowerCase().startsWith(text) && p.name.toLowerCase().includes(text));
    return [...starts, ...contains].slice(0, limit);
}

// Search box with suggestions, arrows move, Enter opens the highlighted player
export function playerSearch(list, base) {
    return {
        query: '',
        active: 0,
        open: false,
        get results() {
            return searchPlayers(list, this.query);
        },
        move(step) {
            const count = this.results.length;
            if (count) this.active = (this.active + step + count) % count;
        },
        go(player = this.results[this.active]) {
            if (player) window.location.href = `${base}/${player.id}`;
        },
    };
}

if (typeof document !== 'undefined') {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('warPage', warPage);
        window.Alpine.data('sortTable', sortTable);
        window.Alpine.data('playerSearch', playerSearch);
        window.Alpine.magic('centerCurrent', () => centerCurrent);
    });
}
