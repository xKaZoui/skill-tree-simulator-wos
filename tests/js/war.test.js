import test from 'node:test';
import assert from 'node:assert/strict';
import { PERFORMANCE_CARDS, classView, sortWarView, filterPlayers, warPerformance, formatStat, statDetail, groupTable, highest, mvp, ranks, searchPlayers, sortByGuild, sortByScore, sortedRows, weekPlayers } from '../../resources/js/war/war.js';

const player = (id, cls, faction, score, extra = {}) => ({
    id, cls, faction, guild: extra.guild ?? null, score, offense: score, support: 0,
    kills: 0, deaths: 0, assists: 0, bases: 0, tanking: 0, ...extra,
});

test('ties share a rank', () => {
    const list = sortByScore([player(1, 1, 0, 50), player(2, 1, 0, 80), player(3, 2, 1, 80), player(4, 3, 2, 10)]);
    const rank = ranks(list);
    assert.deepEqual([rank.get(2), rank.get(3), rank.get(1), rank.get(4)], [1, 1, 3, 4]);
});

test('highest lists every tied player, and nobody for a stat at 0', () => {
    const top = highest([player(1, 1, 0, 50, { kills: 7 }), player(2, 2, 1, 40, { kills: 7 }), player(3, 3, 2, 60)]);
    assert.deepEqual(top.kills, { value: 7, ids: [1, 2] });
    assert.deepEqual(top.score.ids, [3]);
    assert.deepEqual(top.bases, { value: 0, ids: [] });
});

test('MVP is the best of the winning faction, none without a winner', () => {
    const list = [player(1, 1, 0, 900), player(2, 2, 1, 500), player(3, 3, 1, 500)];
    assert.deepEqual(mvp(list, 1), [2, 3]);
    assert.deepEqual(mvp(list, null), []);
});

test('a class view re-ranks inside the class', () => {
    const view = classView([player(1, 1, 0, 900), player(2, 2, 1, 500), player(3, 2, 2, 400), player(4, 2, 0, 100), player(5, 2, 0, 50)], 2);
    assert.deepEqual(view.rows.map((p) => [p.id, p.rank]), [[2, 1], [3, 2], [4, 3], [5, 4]]);
    assert.deepEqual(view.top.map((p) => p.id), [2, 3, 4]);
    assert.deepEqual(view.rest.map((p) => p.id), [5]);
    assert.deepEqual(view.highest.score.ids, [2]);
});

test('guild totals count each player once, best player first', () => {
    const table = groupTable([player(1, 1, 0, 100, { guild: 10, kills: 2 }), player(2, 2, 0, 300, { guild: 10, kills: 1 }), player(3, 3, 1, 50, { guild: null })], 'guild');
    assert.equal(table[0].key, 10);
    assert.equal(table[0].count, 2);
    assert.equal(table[0].score, 400);
    assert.equal(table[0].kills, 3);
    assert.equal(table[0].best.id, 2);
    assert.equal(table[1].key, null);
});

test('a table ranks by any column, both ways, and keeps only the first rows', () => {
    const rows = [{ id: 1, kills: 5 }, { id: 2, kills: 9 }, { id: 3, kills: 5 }, { id: 4, kills: 1 }];
    assert.deepEqual(sortedRows(rows, 'kills').map((r) => [r.id, r.pos]), [[2, 1], [1, 2], [3, 2], [4, 4]]);
    assert.deepEqual(sortedRows(rows, 'kills', false, 2).map((r) => [r.id, r.pos]), [[4, 1], [1, 2]]);
    // a row's own rank field is left alone
    assert.equal(sortedRows([{ id: 1, kills: 1, rank: 7 }], 'kills')[0].rank, 7);
});

test('the search puts names that start with the text first, then the ones that contain it', () => {
    const list = [{ id: 1, name: 'Xigris' }, { id: 2, name: 'Igris' }, { id: 3, name: 'Kimo' }, { id: 4, name: 'igor' }];
    assert.deepEqual(searchPlayers(list, ' ig ').map((p) => p.id), [2, 4, 1]);
    assert.deepEqual(searchPlayers(list, ''), []);
});

test('the week players filter by faction and class, rank inside the filter and show 10 until "show all"', () => {
    const rows = Array.from({ length: 12 }, (_, i) => player(i + 1, 1 + (i % 3), i % 2, 100 - i, { deaths: i }));
    assert.deepEqual(filterPlayers(rows, 1, 2).map((p) => p.id), [2, 8]);
    assert.equal(filterPlayers(rows).length, 12);

    const table = weekPlayers(rows);
    assert.equal(table.key, 'score_share');
    table.setMode('basic');
    assert.equal(table.key, 'score');
    assert.equal(table.list.length, 10);
    table.all = true;
    assert.equal(table.list.length, 12);
    table.pick(0, null);
    assert.deepEqual(table.list.map((p) => [p.id, p.pos]), [[1, 1], [3, 2], [5, 3], [7, 4], [9, 5], [11, 6]]);
    assert.equal(table.count(0, 1), 2);
    // deaths start lowest first
    table.sort('deaths');
    assert.equal(table.list[0].id, 1);
    assert.equal(table.desc, false);
    // back to advanced: its first column, highest first, filters kept
    table.setMode('advanced');
    assert.deepEqual([table.key, table.desc, table.faction], ['score_share', true, 0]);
});

test('by guild puts the strongest guild first with its members together, no guild last', () => {
    const rows = [player(1, 1, 0, 90), player(2, 1, 0, 50, { guild: 7 }), player(3, 1, 0, 40, { guild: 8 }), player(4, 1, 0, 30, { guild: 8 }), player(5, 1, 0, 60, { guild: 7 })];
    // guild 8 = 70, guild 7 = 110
    assert.deepEqual(sortByGuild(rows).map((p) => [p.id, p.pos]), [[5, 1], [2, 2], [3, 3], [4, 4], [1, 5]]);
    assert.deepEqual(sortByGuild(rows, false).map((p) => p.id), [3, 4, 5, 2, 1]);
});

test('advanced stats: no value goes last both ways, and is written as "-"', () => {
    const rows = [{ id: 1, kda: 2.5 }, { id: 2, kda: null }, { id: 3, kda: 4 }];
    assert.deepEqual(sortedRows(rows, 'kda').map((r) => r.id), [3, 1, 2]);
    assert.deepEqual(sortedRows(rows, 'kda', false).map((r) => r.id), [1, 3, 2]);
    assert.equal(formatStat(null, 'kda'), '-');
    assert.equal(formatStat(2.5, 'kda'), '2.50');
    assert.equal(formatStat(37, 'win_rate'), '37%');
    assert.equal(formatStat(12.34, 'score_share'), '12.3%');
    assert.equal(formatStat(0, 'support_share'), '0.0%');
    assert.equal(formatStat(1234.56, 'tank_death'), '1,234.6');
});

test('the tooltip shows what a ratio is made of', () => {
    const texts = {
        kda: '(:kills + :assists) / :lives', tank_death: ':tanking / :lives', score_share: ':score of :team_score', win_rate: ':won of :decided',
        zero_deaths: '(0 = 1)', few: 'only :wars, needs :min', no_winner: 'none',
    };
    const row = { wars: 4, kills: 12, assists: 8, deaths: 5, tanking: 2150, score: 4869, team_score: 12340, won: 3, decided: 4 };
    assert.equal(statDetail(row, 'kda', texts), '(12 + 8) / 5');
    assert.equal(statDetail(row, 'score_share', texts), '4,869 of 12,340');
    assert.equal(statDetail(row, 'win_rate', texts), '3 of 4');
    // 0 deaths counts as 1 and says so
    assert.equal(statDetail({ ...row, deaths: 0 }, 'tank_death', texts), '2,150 / 1 (0 = 1)');
    // too few wars, no war with a winner, plain stats and the helper texts themselves have no tooltip
    assert.equal(statDetail({ ...row, wars: 2 }, 'kda', texts, 3), 'only 2, needs 3');
    assert.equal(statDetail({ ...row, decided: 0 }, 'win_rate', texts), 'none');
    assert.equal(statDetail(row, 'kills', texts), null);
    assert.equal(statDetail(row, 'few', texts), null);
});

test('performance in one war is against the faction totals of that war', () => {
    const rows = warPerformance([
        player(1, 1, 0, 300, { offense: 100, support: 200, kills: 2, assists: 3, deaths: 0, tanking: 50 }),
        player(2, 1, 0, 100, { offense: 100, support: 0, kills: 3, deaths: 2, tanking: 40 }),
        player(3, 1, 1, 500, { offense: 500, support: 0, kills: 9, deaths: 1 }),
        player(4, 1, 0, 0, { offense: 0, support: 0 }),
    ]);
    const [healer, fighter, enemy, idle] = rows;
    // light: 400 points, 200 support, 5 kills; the enemy faction doesn't count
    assert.deepEqual([healer.team_score, healer.team_support, healer.team_kills], [400, 200, 5]);
    assert.equal(healer.score_share, 75);
    assert.equal(healer.support_share, 100);
    // 0 deaths counts as 1
    assert.equal(healer.kda, 5);
    assert.equal(healer.tank_death, 50);
    assert.equal(healer.attack_share, 33);
    assert.equal(fighter.kda, 1.5);
    assert.equal(fighter.support_share, 0);
    assert.equal(enemy.score_share, 100);
    // nothing done: no division by zero
    assert.deepEqual([idle.score_share, idle.attack_share, idle.kda], [0, 0, 0]);
});

test('the performance cards leave out players with under 1% of their faction points', () => {
    const rows = warPerformance([
        player(1, 1, 0, 990, { offense: 990, support: 0, kills: 1, deaths: 5 }),
        // 10 of 1000 points = 1%, still counts; 2 of 1002 would not
        player(2, 1, 0, 10, { offense: 10, support: 0, tanking: 500, deaths: 0 }),
        player(3, 1, 1, 2, { offense: 2, support: 0, tanking: 900, deaths: 0 }),
        player(4, 1, 1, 400, { offense: 400, support: 0, tanking: 10, deaths: 1 }),
    ]);
    const view = classView(rows, 0);
    assert.deepEqual(PERFORMANCE_CARDS.filter((stat) => !(stat in view.highest)), []);
    assert.deepEqual(view.highest.tank_death.ids, [2]);
    // the plain stats still count everyone
    assert.deepEqual(view.highest.tanking.ids, [3]);
});

test('the war list sorted by another stat: new order, the rank digits follow it, top 3 split again', () => {
    const view = classView([player(1, 1, 0, 300, { kills: 1 }), player(2, 1, 0, 200, { kills: 9 }), player(3, 1, 1, 100, { kills: 9 }), player(4, 1, 1, 50, { kills: 4 })], 0);
    assert.equal(sortWarView(view, 'score'), view);
    const byKills = sortWarView(view, 'kills');
    // 2 and 3 both have 9 kills: 2 has more points, so 2 is 1st and 3 is 2nd
    assert.deepEqual(byKills.rows.map((p) => [p.id, p.rank]), [[2, 1], [3, 2], [4, 3], [1, 4]]);
    assert.deepEqual(byKills.top.map((p) => p.id), [2, 3, 4]);
    assert.deepEqual(byKills.rest.map((p) => p.id), [1]);
    // lowest first, and the side card values are untouched
    assert.deepEqual(sortWarView(view, 'kills', false).rows.map((p) => p.id), [1, 4, 2, 3]);
    // the same stat and the same points still share a rank
    const tied = classView([player(1, 1, 0, 100, { kills: 0 }), player(2, 1, 0, 100, { kills: 0 }), player(3, 1, 0, 50, { kills: 0 })], 0);
    assert.deepEqual(sortWarView(tied, 'kills').rows.map((p) => [p.id, p.rank]), [[1, 1], [2, 1], [3, 3]]);
    assert.equal(byKills.highest, view.highest);
    // the original view keeps its points ranks
    assert.deepEqual(view.rows.map((p) => p.rank), [1, 2, 3, 4]);
});
