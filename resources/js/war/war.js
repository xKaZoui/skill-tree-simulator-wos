// One Flammio war

export const STATS = ['score', 'offense', 'support', 'kills', 'assists', 'deaths', 'bases', 'tanking'];
export const CLASSES = [1, 2, 3];
// performance in one war (the row stats in that mode) and the ones with a side card
export const WAR_PERFORMANCE = ['score_share', 'support_share', 'kda', 'kill_share', 'tank_death', 'score_death', 'attack_share'];
export const PERFORMANCE_CARDS = ['score_share', 'support_share', 'kda', 'kill_share', 'tank_death', 'score_death'];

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
export function highest(players, stats = STATS) {
    return Object.fromEntries(stats.map((stat) => {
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
        // performance cards only count players with at least 1% of their faction's points (not someone who barely played)
        highest: { ...highest(list), ...highest(list.filter((p) => p.score_share >= 1), PERFORMANCE_CARDS) },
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

// Each player's performance in one war, against their faction's totals in it (0 deaths counts as 1)
export function warPerformance(players) {
    const teams = new Map();
    for (const p of players) {
        const team = teams.get(p.faction) ?? { score: 0, support: 0, kills: 0 };
        team.score += p.score;
        team.support += p.support;
        team.kills += p.kills;
        teams.set(p.faction, team);
    }
    const share = (part, whole) => (whole > 0 ? (100 * part) / whole : 0);
    return players.map((p) => {
        const team = teams.get(p.faction);
        const lives = Math.max(1, p.deaths);
        return {
            ...p,
            team_score: team.score,
            team_support: team.support,
            team_kills: team.kills,
            score_share: share(p.score, team.score),
            support_share: share(p.support, team.support),
            kda: (p.kills + p.assists) / lives,
            kill_share: share(p.kills + p.assists, team.kills),
            tank_death: p.tanking / lives,
            score_death: p.score / lives,
            attack_share: Math.round(share(p.offense, p.score)),
        };
    });
}

// The breakdown tooltip: hover with a mouse, tap on phones (shared by the war page and the weekly table)
export function tooltip(details, minWars) {
    return {
        tip: { text: '', x: 0, y: 0 },
        tipEl: null,
        tipShow(el, row, key) {
            const text = statDetail(row, key, details, minWars);
            if (!text) return;
            const box = el.getBoundingClientRect();
            this.tip = { text, x: Math.min(Math.max(box.left + box.width / 2, 140), window.innerWidth - 140), y: box.top - 6 };
            this.tipEl = el;
        },
        tipHide() {
            this.tip.text = '';
            this.tipEl = null;
        },
        tipTap(event, el, row, key) {
            if (event.pointerType === 'mouse') return;
            if (this.tipEl === el) this.tipHide();
            else this.tipShow(el, row, key);
        },
    };
}

// A class view sorted by another stat: rows in that order, the rank digits follow it, top 3 / rest split again
// A tie on that stat is broken by points (only the same stat and the same points share a rank)
export function sortWarView(view, key, desc = true) {
    if (key === 'score' && desc) return view;
    const order = (a, b) => (desc ? b[key] - a[key] : a[key] - b[key]) || b.score - a.score;
    const rows = [...view.rows].sort(order).map((row, i, list) => ({ ...row, rank: 1 + list.filter((other) => order(other, row) < 0).length }));
    return { ...view, rows, top: rows.slice(0, 3), rest: rows.slice(3) };
}

export function warPage(payload, details = {}) {
    const players = warPerformance(payload.players);
    const views = Object.fromEntries([0, ...CLASSES].map((c) => [c, classView(players, c)]));
    const overall = new Map(views[0].rows.map((p) => [p.id, p.rank]));
    const mvps = mvp(players, payload.winner);
    const sorted = new Map();

    return {
        ...tooltip(details, 0),
        // stats (default) or performance in the rows and side cards
        mode: 'basic',
        // sort of the list (points by default), the MVP ribbon follows the player wherever they land
        key: 'score',
        desc: true,
        cls: 0,
        showBest: false,
        sections: typeof location !== 'undefined' && location.hash === '#guilds',
        factions: groupTable(players, 'faction'),
        // players without a guild aren't ranked as one
        guilds: groupTable(players.filter((p) => p.guild !== null), 'guild'),
        best: CLASSES.map((c) => ({ cls: c, player: views[c].rows[0] ?? null })),
        overallMax: views[0].max,

        get view() {
            const id = `${this.cls}-${this.key}-${this.desc}`;
            if (!sorted.has(id)) sorted.set(id, sortWarView(views[this.cls], this.key, this.desc));
            return sorted.get(id);
        },
        sort(column) {
            this.desc = this.key === column ? !this.desc : column !== 'deaths';
            this.key = column;
        },
        // a stat of the other mode isn't on screen anymore: back to points
        setMode(mode) {
            this.mode = mode;
            if (this.key !== 'score' && (mode === 'basic') !== STATS.includes(this.key)) Object.assign(this, { key: 'score', desc: true });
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
            return this.view.highest[stat]?.ids.includes(p.id) ?? false;
        },
        value(p, stat) {
            return STATS.includes(stat) ? this.number(p[stat]) : formatStat(p[stat], stat);
        },
        cardValue(stat) {
            const value = this.view.highest[stat].value;
            return STATS.includes(stat) ? this.number(value) : formatStat(value, stat);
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
    // no value (null) always goes last
    const value = (row) => row[key] ?? (desc ? -Infinity : Infinity);
    const sorted = [...rows].sort((a, b) => (desc ? value(b) - value(a) : value(a) - value(b)) || 0);
    return (limit ? sorted.slice(0, limit) : sorted).map((row) => ({
        ...row,
        pos: 1 + rows.filter((other) => (desc ? value(other) > value(row) : value(other) < value(row))).length,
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

// Players of one faction and/or one class (null = all)
export function filterPlayers(rows, faction = null, cls = null) {
    return rows.filter((p) => (faction === null || p.faction === faction) && (cls === null || p.cls === cls));
}

// By guild: strongest guild (most points together) first, its members best first, no guild last; # is the place in the list
export function sortByGuild(rows, desc = true) {
    const totals = new Map();
    for (const row of rows) {
        if (row.guild !== null) totals.set(row.guild, (totals.get(row.guild) ?? 0) + row.score);
    }
    const strength = (row) => (row.guild === null ? null : totals.get(row.guild));
    return [...rows].sort((a, b) => {
        if (strength(a) === null || strength(b) === null) return (strength(a) === null) - (strength(b) === null) || b.score - a.score;
        return (desc ? strength(b) - strength(a) : strength(a) - strength(b)) || a.guild - b.guild || b.score - a.score;
    }).map((row, i) => ({ ...row, pos: i + 1 }));
}

// A weekly stat as text: decimals for ratios, % for shares, "-" when there's none
const DECIMALS = { average: 1, kda: 2, score_share: 1, support_share: 1, kill_share: 1, tank_death: 1, score_death: 1, bases_war: 2 };
const PERCENT = ['score_share', 'support_share', 'kill_share', 'win_rate', 'mvp_rate', 'attack_share'];
export function formatStat(value, key) {
    if (value === null || value === undefined) return '-';
    const digits = DECIMALS[key] ?? 0;
    const text = value.toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits });
    return PERCENT.includes(key) ? `${text}%` : text;
}

// What a weekly ratio is made of, from the texts in lang war.week.detail (null for plain stats)
export function statDetail(row, key, texts, minWars = 3) {
    if (!(key in texts) || key === 'few' || key === 'zero_deaths' || key === 'no_winner') return null;
    const fill = (text) => text.replace(/:(\w+)/g, (match, name) => (name in values ? values[name].toLocaleString('en-US') : match));
    const values = { ...row, lives: Math.max(1, row.deaths), part: row.kills + row.assists, min: minWars };
    if (row.wars < minWars) return fill(texts.few);
    if (key === 'win_rate' && !row.decided) return texts.no_winner;
    const text = fill(texts[key]);
    return row.deaths === 0 && ['kda', 'tank_death', 'score_death'].includes(key) ? `${text} ${texts.zero_deaths}` : text;
}

// The week's players: faction and class filters, rank by any column, top 10 until "show all"
export function weekPlayers(rows, limit = 10, details = {}, minWars = 3) {
    return {
        ...tooltip(details, minWars),
        // advanced or basic stats, each ranked by its first column at first
        mode: 'advanced',
        key: 'score_share',
        desc: true,
        faction: null,
        cls: null,
        all: false,
        get main() {
            return this.mode === 'advanced' ? 'score_share' : 'score';
        },
        setMode(mode) {
            Object.assign(this, { mode });
            Object.assign(this, { key: this.main, desc: true });
        },
        value(row, key) {
            return formatStat(row[key], key);
        },
        sort(column) {
            this.desc = this.key === column ? !this.desc : column !== 'deaths';
            this.key = column;
        },
        get rows() {
            return filterPlayers(rows, this.faction, this.cls);
        },
        get list() {
            if (this.key === 'guild') return sortByGuild(this.rows, this.desc).slice(0, this.all ? undefined : limit);
            return sortedRows(this.rows, this.key, this.desc, this.all ? null : limit);
        },
        // the stat shown big on the phone cards (the first column while sorted by guild)
        get shown() {
            return this.key === 'guild' ? this.main : this.key;
        },
        get filtered() {
            return this.faction !== null || this.cls !== null;
        },
        count(faction, cls) {
            return filterPlayers(rows, faction, cls).length;
        },
        // from a best-of card: its filter, ranked by the first column
        pick(faction, cls) {
            Object.assign(this, { faction, cls, all: false, key: this.main, desc: true });
        },
        get max() {
            return Math.max(1, ...rows.map((row) => row.score));
        },
        style(faction) {
            return FACTION_STYLE[faction];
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
        window.Alpine.data('weekPlayers', weekPlayers);
        window.Alpine.data('playerSearch', playerSearch);
        window.Alpine.magic('centerCurrent', () => centerCurrent);
    });
}
