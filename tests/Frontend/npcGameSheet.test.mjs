import assert from 'node:assert/strict';
import { test } from 'node:test';
import { normalizeGameSheet } from '../../resources/js/lib/npcGameSheet.ts';

void test('conserve les statistiques et les compétences Edge sans lire de seuils Cthulhu', () => {
    const sheet = normalizeGameSheet({
        ruleset: 'eote',
        values: { brawn: 3 },
        lists: { skills: [{ name: 'Sang-froid', rank: 2 }] },
        thresholds: [],
    });

    assert.equal(sheet.values.brawn, 3);
    assert.deepEqual(sheet.lists.skills, [{ name: 'Sang-froid', rank: 2 }]);
    assert.equal(sheet.thresholds, null);
});

void test('supporte une ancienne fiche partielle et conserve les vrais seuils de Cthulhu', () => {
    assert.equal(normalizeGameSheet(null), null);
    assert.equal(normalizeGameSheet({}), null);
    const partial = normalizeGameSheet({ ruleset: 'eote', values: null });
    assert.deepEqual(partial.values, {});
    assert.deepEqual(partial.lists, {});

    const thresholds = {
        values: {},
        skills: [{ normal: 45, hard: 22, extreme: 9 }],
    };
    assert.deepEqual(
        normalizeGameSheet({ ruleset: 'coc7', thresholds }).thresholds,
        thresholds,
    );
});
