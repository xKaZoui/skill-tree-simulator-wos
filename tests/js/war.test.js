import test from 'node:test';
import assert from 'node:assert/strict';
import { classView, groupTable, highest, mvp, ranks, searchPlayers, sortByScore, sortedRows } from '../../resources/js/war/war.js';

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
