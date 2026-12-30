import assert from 'node:assert/strict';
import { resolve } from 'node:path';
import { test } from 'node:test';
import { createInertiaApp } from '@inertiajs/vue3';
import vue from '@vitejs/plugin-vue';
import { createServer } from 'vite';
import { renderToString } from 'vue/server-renderer';

void test('les formulaires et fiches rendent les champs et relations des propositions', async () => {
    const quest = {
        title: 'Quête éditable',
        summary: 'Résumé prérempli',
        details: {
            objective: 'Retrouver la cloche',
            private_notes: 'Secret de quête',
            character_ids: [42],
        },
    };
    const server = await createServer({
        configFile: false,
        plugins: [
            {
                name: 'test-campaign-proposal',
                enforce: 'pre',
                load(id) {
                    if (!id.endsWith('/lib/campaignGeneration.ts')) return;
                    return `import { ref } from 'vue';
                        export const useCampaignGeneration = () => ({
                            proposal: ref(${JSON.stringify(quest)}),
                            revision: ref(1), busy: ref(false), error: ref(''),
                            generate() {}, clear() {}
                        });`;
                },
            },
            vue(),
        ],
        resolve: { alias: { '@': resolve('resources/js') } },
        optimizeDeps: { noDiscovery: true, include: [] },
        server: { middlewareMode: true, hmr: false },
        appType: 'custom',
    });

    async function render(component, props) {
        const { default: view } = await server.ssrLoadModule(
            '/resources/js/components/' + component + '.vue',
        );
        const renderInertia = await createInertiaApp({ resolve: () => view });
        const { body } = await renderInertia(
            { component, props, url: '/', version: null },
            renderToString,
        );
        return body.replace(/<script\b[^>]*>[\s\S]*?<\/script>/g, '');
    }

    function includes(html, values) {
        for (const value of values) assert.ok(html.includes(value), value);
    }

    try {
        const place = {
            name: 'Phare éditable',
            type: 'building',
            status: 'undiscovered',
            summary: 'Résumé du phare',
            description: 'Les embruns',
            details: {
                ambience: 'Brume',
                points_of_interest: [{ name: 'Lanterne' }],
                character_ids: [42],
            },
            private_details: { secrets: 'Trappe cachée' },
        };
        const characters = [{ id: 42, name: 'Alix' }];
        const entryNpcs = {
            fields: {},
            linked: [
                {
                    ...characters[0],
                    game_sheet: {
                        ruleset: 'eote',
                        values: { brawn: 3 },
                        lists: { skills: [{ name: 'Sang-froid', rank: 2 }] },
                        thresholds: [],
                    },
                },
                { id: 43, name: 'Ancien PNJ', hasGameSheet: false },
            ],
            manage: {
                existing: [],
                schemas: {
                    eote: {
                        label: 'Edge of the Empire',
                        fields: { brawn: { label: 'Vigueur' } },
                        lists: {
                            skills: {
                                label: 'Compétences',
                                fields: {
                                    name: { label: 'Nom' },
                                    rank: { label: 'Rang' },
                                },
                            },
                        },
                    },
                },
            },
        };
        const relations = [
            {
                key: 'character_ids',
                label: 'Personnages et PNJ liés',
                options: characters,
            },
        ];
        const defaultImage = '/default.png';
        const placeForm = await render('CampaignPlaceForm', {
            action: '/places',
            campaignId: 7,
            initialValues: place,
            defaultImage,
            relations,
        });
        includes(placeForm, [
            'value="Phare éditable"',
            'Résumé du phare',
            'Les embruns',
            'Lanterne',
            'Trappe cachée',
            'value="42" checked',
            'Générer une image',
        ]);
        assert.ok(!placeForm.includes('name="_method"'));
        const placeSheet = await render('CampaignPlaceSheet', {
            campaignId: 7,
            place: { id: 14, ...place, update_url: '/places/14' },
            relations,
            notes: [],
            sessions: [],
            defaultImage,
            entryNpcs,
        });
        includes(placeSheet, [
            'Résumé du phare',
            'Les embruns',
            'Brume',
            'Lanterne',
            'Alix',
            'Vigueur 3',
            'Sang-froid',
            'Aucune fiche de jeu enregistrée',
            'aria-label="Importer une image"',
            'aria-label="Générer une image"',
        ]);

        const questProps = {
            campaignId: 7,
            campaignName: 'Campagne',
            quests: [],
            createUrl: '/quests',
            generateUrl: '/quests/generate',
            defaultImage,
            places: [],
            characters,
        };
        const questForm = await render('CampaignQuests', questProps);
        includes(questForm, [
            'value="Quête éditable"',
            'Résumé prérempli',
            'Retrouver la cloche',
            'Secret de quête',
            'value="42" checked',
            'Générer une image',
        ]);
        const questSheet = await render('CampaignQuests', {
            ...questProps,
            questId: 9,
            quests: [{ id: 9, status: 'proposed', ...quest }],
            entryNpcs,
        });
        includes(questSheet, [
            'Résumé prérempli',
            'Retrouver la cloche',
            'Secret de quête',
            'Alix',
        ]);
        const campaignFields = await render('CampaignSettingsFields', {
            idPrefix: 'campaign',
            campaignId: 7,
            errors: {},
        });
        includes(campaignFields, [
            'Carte de campagne',
            'Téléverser une carte',
            'Générer une image',
        ]);
    } finally {
        await server.close();
    }
});
