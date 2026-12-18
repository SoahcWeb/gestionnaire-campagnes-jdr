import assert from 'node:assert/strict';
import { access } from 'node:fs/promises';
import { test } from 'node:test';
import {
    campaignListBackgroundUrl,
    placeCountLabels,
    placeCountPlaqueUrl,
    placePanoramaUrl,
    placesBackgroundUrl,
} from '../../resources/js/lib/campaignPlaces.ts';

void test('sélectionne les huit fonds illustrés des listes par univers', async () => {
    for (const artwork of ['dnd5e', 'cthulhu', 'vampire', 'starwars']) {
        const backgrounds = [
            [
                'places',
                `/images/campaigns/places/place-background-${artwork}.webp`,
            ],
            [
                'quests',
                `/images/campaigns/quests/quest-background-${artwork}.webp`,
            ],
        ];

        for (const [section, expected] of backgrounds) {
            const path = campaignListBackgroundUrl(section, artwork);
            assert.equal(path, expected);
            await access(new URL(`../../public${path}`, import.meta.url));
        }
    }

    assert.equal(campaignListBackgroundUrl('overview', 'dnd5e'), undefined);
    assert.equal(campaignListBackgroundUrl('places', 'inconnu'), undefined);
});

void test('sélectionne un fond de lieux publié pour chaque thème de campagne', async () => {
    const themes = {
        dnd: 'dnd5e',
        starwars: 'starwars',
        vampire: 'vampire',
        cthulhu: 'cthulhu',
        classic: 'dnd5e',
        inconnu: 'dnd5e',
    };

    for (const [theme, artwork] of Object.entries(themes)) {
        const path = placesBackgroundUrl(theme);
        assert.equal(
            path,
            `/images/campaigns/places/places-bg-${artwork}.webp`,
        );
        await access(new URL(`../../public${path}`, import.meta.url));
    }
});

void test('utilise les plaques vierges des quatre univers', async () => {
    for (const artwork of ['dnd5e', 'cthulhu', 'vampire', 'starwars']) {
        const path = placeCountPlaqueUrl(artwork);
        assert.equal(
            path,
            `/images/campaigns/places/onglet-vide-${artwork}.png`,
        );
        await access(new URL(`../../public${path}`, import.meta.url));
    }
});

void test('compte seulement les lieux marqués comme visités et accorde les libellés', () => {
    assert.deepEqual(placeCountLabels([]), {
        total: '0 lieu',
        visited: '0 visité',
    });
    assert.deepEqual(placeCountLabels([{ status: 'visited' }]), {
        total: '1 lieu',
        visited: '1 visité',
    });
    assert.deepEqual(
        placeCountLabels([
            { status: 'discovered' },
            { status: 'undiscovered' },
            { status: 'visited' },
            { status: 'visited' },
            {},
        ]),
        { total: '5 lieux', visited: '2 visités' },
    );
});

void test('sélectionne la bannière panoramique publiée de chaque univers', async () => {
    for (const artwork of ['dnd5e', 'cthulhu', 'vampire', 'starwars']) {
        const path = placePanoramaUrl(artwork);
        assert.equal(
            path,
            `/images/campaigns/places/place-banner-${artwork}-panorama.webp`,
        );
        await access(new URL(`../../public${path}`, import.meta.url));
    }

    assert.equal(placePanoramaUrl('inconnu'), undefined);
});
