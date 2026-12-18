<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Compass,
    Feather,
    Layers,
    Mountain,
    ScrollText,
    Sparkles,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CampaignArtwork from '@/components/CampaignArtwork.vue';
import CampaignGenerationForm from '@/components/CampaignGenerationForm.vue';
import CampaignSettingsFields from '@/components/CampaignSettingsFields.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCampaignGeneration } from '@/lib/campaignGeneration';
import { show, store } from '@/routes/campaigns';
import type { CampaignSettings } from '@/types/campaign';

const props = defineProps<{
    campaigns: {
        id: number;
        name: string;
        frame: string | null;
        theme: string;
    }[];
    gameTypes: string[];
    generateUrl: string | null;
}>();

const page = usePage();
const canCreate = computed(() => page.props.auth.capabilities.create_campaign);
const gameType = ref(props.gameTypes[0] ?? '');
const optionsOpen = ref(false);
const aiOpen = ref(false);
const saving = ref(false);
const { proposal, revision, busy, error, generate, clear } =
    useCampaignGeneration<{
        name: string;
        description?: string | null;
        context?: string | null;
        game_type: string;
        settings?: CampaignSettings;
    }>();

watch(proposal, (values) => {
    if (!values) return;
    gameType.value = values.game_type;
    optionsOpen.value = true;
});

function cancelGeneration() {
    if (
        proposal.value &&
        !window.confirm('Abandonner la proposition de campagne ?')
    )
        return;
    clear();
    aiOpen.value = false;
}

function revealAdvancedErrors(errors: Record<string, string>) {
    if (
        Object.keys(errors).some(
            (key) =>
                key === 'description' ||
                key === 'map_file' ||
                key === 'settings' ||
                key.startsWith('settings.'),
        )
    ) {
        optionsOpen.value = true;
    }
}

function syncOptions(event: Event) {
    optionsOpen.value = (event.currentTarget as HTMLDetailsElement).open;
}
</script>

<template>
    <Head title="Campagnes" />
    <div class="chronicles chronicles-workspace campaigns-page">
        <div class="campaigns-background-clip" aria-hidden="true">
            <div
                class="campaigns-background"
                style="
                    background-image: url('/images/campaigns/campaigns-background-vertical.png');
                "
            />
        </div>
        <header class="dashboard-grimoire-heading">
            <Compass class="dashboard-heading-compass" aria-hidden="true" />
            <h1>Votre grimoire de campagne</h1>
            <div class="chronicles-ornament" aria-hidden="true">✦</div>
            <p>
                Vos mondes, vos héros, leurs aventures... réunis en un seul
                lieu.
            </p>
        </header>

        <div
            class="campaigns-columns"
            :class="{ 'campaigns-columns--listing': !canCreate }"
        >
            <section
                v-if="canCreate"
                class="campaign-scroll"
                aria-labelledby="create-heading"
                style="
                    border-image-source: url('/images/dashboard/campaign-form-scroll.png');
                "
            >
                <h2 id="create-heading">Créer une campagne</h2>
                <div class="chronicles-ornament" aria-hidden="true">✦</div>

                <Button
                    v-if="generateUrl && !aiOpen"
                    type="button"
                    variant="outline"
                    :disabled="saving"
                    @click="aiOpen = true"
                    >Utiliser l’IA</Button
                >
                <div v-if="generateUrl && aiOpen" class="grid gap-3">
                    <p class="text-sm">
                        Système de jeu utilisé pour la génération ·
                        {{ gameType }}
                    </p>
                    <CampaignGenerationForm
                        kind="campaign"
                        :busy="busy"
                        :disabled="saving"
                        :error="error"
                        :has-proposal="!!proposal"
                        @generate="
                            generate(generateUrl, {
                                ...$event,
                                game_type: gameType,
                            })
                        "
                    />
                    <Button
                        type="button"
                        variant="outline"
                        class="justify-self-start"
                        :disabled="saving"
                        @click="cancelGeneration"
                        >Annuler</Button
                    >
                </div>

                <Form
                    :key="proposal ? revision : 0"
                    v-bind="store.form()"
                    class="campaign-form"
                    :options="{
                        preserveScroll: 'errors',
                        preserveState: 'errors',
                    }"
                    reset-on-success
                    @start="saving = true"
                    @finish="saving = false"
                    @error="revealAdvancedErrors"
                    v-slot="{ errors, processing }"
                >
                    <p
                        v-if="Object.keys(errors).length"
                        role="alert"
                        class="text-sm font-medium text-red-800"
                    >
                        Vérifiez les champs signalés.
                    </p>

                    <div class="campaign-form-primary">
                        <div class="grid min-w-0 gap-1">
                            <Label for="campaign-name"
                                ><Feather aria-hidden="true" /> Nom de la
                                campagne</Label
                            >
                            <Input
                                id="campaign-name"
                                name="name"
                                :default-value="proposal?.name"
                                required
                                maxlength="120"
                                :aria-invalid="!!errors.name"
                                :aria-describedby="
                                    errors.name
                                        ? 'campaign-name-error'
                                        : undefined
                                "
                            />
                            <InputError
                                id="campaign-name-error"
                                :message="errors.name"
                            />
                        </div>

                        <div class="grid min-w-0 gap-1">
                            <Label for="campaign-game-type"
                                ><Layers aria-hidden="true" /> Système de
                                jeu</Label
                            >
                            <select
                                id="campaign-game-type"
                                v-model="gameType"
                                name="game_type"
                                required
                                :aria-invalid="!!errors.game_type"
                                :aria-describedby="
                                    errors.game_type
                                        ? 'campaign-game-type-error'
                                        : undefined
                                "
                            >
                                <option
                                    v-for="gameType in gameTypes"
                                    :key="gameType"
                                    :value="gameType"
                                >
                                    {{ gameType }}
                                </option>
                            </select>
                            <InputError
                                id="campaign-game-type-error"
                                :message="errors.game_type"
                            />
                        </div>
                    </div>

                    <img
                        v-if="gameType === 'Star Wars'"
                        src="/images/campaigns/themes/campaign-card-starwars.webp"
                        alt="Aperçu du thème Star Wars"
                        width="2172"
                        height="724"
                        class="w-full rounded-md"
                    />

                    <div class="grid gap-1">
                        <Label for="campaign-context"
                            ><ScrollText aria-hidden="true" /> Informations
                            utiles pour la création</Label
                        >
                        <textarea
                            id="campaign-context"
                            name="context"
                            :value="proposal?.context ?? ''"
                            rows="3"
                            maxlength="10000"
                            placeholder="Décrivez le contexte, l’ambiance, les thèmes et les enjeux de la campagne."
                            :aria-invalid="!!errors.context"
                            :aria-describedby="
                                errors.context
                                    ? 'campaign-context-error'
                                    : undefined
                            "
                        />
                        <InputError
                            id="campaign-context-error"
                            :message="errors.context"
                        />
                    </div>

                    <details
                        class="campaign-form-options"
                        :open="optionsOpen"
                        @toggle="syncOptions"
                    >
                        <summary class="cursor-pointer text-sm font-medium">
                            Options facultatives et carte
                        </summary>
                        <div class="mt-2 grid min-w-0 gap-3">
                            <div class="grid gap-1">
                                <Label for="campaign-description"
                                    >Description de la campagne</Label
                                >
                                <textarea
                                    id="campaign-description"
                                    name="description"
                                    :value="proposal?.description ?? ''"
                                    rows="2"
                                    maxlength="10000"
                                    :aria-invalid="!!errors.description"
                                    :aria-describedby="
                                        errors.description
                                            ? 'campaign-description-error'
                                            : undefined
                                    "
                                />
                                <InputError
                                    id="campaign-description-error"
                                    :message="errors.description"
                                />
                            </div>
                            <CampaignSettingsFields
                                id-prefix="create-campaign"
                                :game-type="gameType"
                                :settings="proposal?.settings"
                                :errors="errors"
                            />
                        </div>
                    </details>

                    <Button
                        type="submit"
                        class="campaign-submit"
                        :disabled="processing || busy"
                    >
                        <Sparkles aria-hidden="true" />
                        {{
                            processing
                                ? 'Création en cours…'
                                : 'Créer la campagne'
                        }}
                    </Button>
                </Form>
            </section>

            <section
                class="campaign-list"
                aria-labelledby="campaign-list-heading"
            >
                <div class="campaign-list-heading">
                    <span class="campaign-list-ribbon" aria-hidden="true"
                        ><Mountain
                    /></span>
                    <div>
                        <h2 id="campaign-list-heading">
                            Campagnes en cours
                        </h2>
                        <div class="chronicles-ornament" aria-hidden="true">
                            ✦
                        </div>
                    </div>
                </div>
                <p v-if="!campaigns.length" class="campaign-list-empty">
                    Vous n’avez encore créé aucune campagne.
                </p>
                <ul v-else class="grid gap-3">
                    <li
                        v-for="campaign in campaigns"
                        :key="campaign.id"
                        class="min-w-0"
                    >
                        <Link
                            :href="show(campaign.id)"
                            class="campaign-row"
                            :data-campaign-theme="campaign.theme"
                        >
                            <CampaignArtwork
                                :campaign-id="campaign.id"
                                :frame-id="campaign.frame"
                                :theme="campaign.theme"
                            />
                            <span>{{ campaign.name }}</span>
                            <ArrowRight
                                class="campaign-row-arrow"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>

<style scoped>
.campaigns-page {
    --foreground: #301b0c;
    --muted-foreground: #644a2e;
    --ring: #80530e;
    position: relative;
    isolation: isolate;
    flex: 1 0 auto;
    padding: clamp(2rem, 3.8vw, 4.5rem) clamp(1.25rem, 2.6vw, 3rem)
        clamp(3rem, 5vw, 6rem);
    border: 1px solid #ad7940;
    border-radius: 0.875rem;
    box-shadow: 0 4px 12px #080c1490;
    font-family: Georgia, ui-serif, serif;
}

.campaigns-background-clip {
    position: absolute;
    inset: 0;
    z-index: 0;
    clip-path: inset(0 round 0.875rem);
    pointer-events: none;
}

.campaigns-background {
    position: fixed;
    inset: 0;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    pointer-events: none;
}

.campaigns-page > :is(header, .campaigns-columns) {
    position: relative;
    z-index: 1;
}

@media (min-aspect-ratio: 1/1) {
    .campaigns-background {
        background-position: center bottom;
    }
}

.campaign-row[data-campaign-theme='starwars'] {
    border-color: var(--starwars-border);
    background: var(--starwars-surface);
    color: var(--starwars-ink);
}

.campaigns-columns {
    display: grid;
    gap: clamp(1.25rem, 3vw, 2.75rem);
    align-items: start;
}

.campaign-scroll {
    display: grid;
    justify-self: center;
    width: min(100%, 40rem);
    min-width: 0;
    padding-block: 0.5rem;
    border: solid transparent;
    border-width: clamp(2.75rem, 8vw, 5.5rem) 0;
    border-image-slice: 205 100 fill;
    border-image-width: 1 9.2%;
    border-image-repeat: stretch;
}

.campaign-scroll h2 {
    width: 76%;
    margin-inline: auto;
    text-align: center;
}

.campaigns-page h2 {
    font-size: clamp(1.35rem, 2.35vw, 2.35rem);
    overflow-wrap: anywhere;
}

.campaign-scroll .chronicles-ornament {
    width: 65%;
    margin: 0.3rem auto 0.8rem;
}

.campaign-form {
    display: grid;
    container-type: inline-size;
    gap: 0.7rem;
    width: min(76%, 29rem);
    min-width: 0;
    margin-inline: auto;
    overflow-wrap: anywhere;
}

.campaign-form-primary {
    display: grid;
    gap: 0.65rem;
}

@container (min-width: 24rem) {
    .campaign-form-primary {
        grid-template-columns: minmax(0, 0.8fr) minmax(0, 1.2fr);
    }
}

.campaign-form-options {
    min-width: 0;
    padding-block: 0.25rem;
}

.campaign-form :deep(fieldset) {
    min-inline-size: 0;
}

.campaign-form :deep(label) {
    gap: 0.55rem;
    font-size: 1rem;
    line-height: 1.2;
}

.campaign-form :deep(label svg) {
    width: 1.15rem;
    height: 1.15rem;
    flex-shrink: 0;
    color: #825018;
}

.campaign-form :deep(:is(input, select, textarea)) {
    display: block;
    width: 100%;
    min-width: 0;
    border: 1px solid #977042;
    border-radius: 0.4rem;
    background-color: #fff5df;
    padding: 0.4rem 0.6rem;
    color: var(--foreground);
    font-size: 1rem;
}

.campaign-form :deep(textarea) {
    resize: vertical;
}

.campaign-form :deep(textarea::placeholder) {
    color: #725638;
    font-style: italic;
}

.campaign-submit {
    justify-self: center;
    height: auto;
    max-width: 100%;
    min-height: 2.5rem;
    padding: 0.45rem 0.9rem;
    border: 1px solid #8a5318;
    border-radius: 0.45rem;
    background: linear-gradient(#f5cc78, #c28631);
    color: #2d1708;
    box-shadow:
        inset 0 0 0 2px #ffe4a8,
        0 3px 4px #59370d60;
    font-size: 1rem;
    font-weight: 700;
    white-space: normal;
}

.campaign-submit:hover {
    background: #f0c16a;
}

.campaign-list {
    min-width: 0;
}

.campaign-list-heading {
    display: flex;
    align-items: center;
    gap: clamp(0.65rem, 1.5vw, 1.15rem);
    margin-bottom: 1.15rem;
}

.campaign-list-heading .chronicles-ornament {
    margin-top: 0.4rem;
}

.campaign-scroll .chronicles-ornament,
.campaign-list-heading .chronicles-ornament {
    color: #80530e;
}

.campaign-list-ribbon {
    display: grid;
    width: 2.8rem;
    height: 3.65rem;
    flex-shrink: 0;
    place-items: center;
    padding-bottom: 0.4rem;
    border: 2px solid #d5aa62;
    background: linear-gradient(90deg, #6e4219, #9b652b, #633911);
    color: #ffde9e;
    clip-path: polygon(0 0, 100% 0, 100% 100%, 50% 77%, 0 100%);
}

.campaign-row {
    display: grid;
    grid-template-columns: minmax(0, 35%) minmax(0, 1fr) auto;
    align-items: center;
    gap: clamp(0.5rem, 1.3vw, 1rem);
    padding: 0.35rem;
    border: 3px double #b18447;
    border-radius: 0.75rem;
    background: #fff0d2c9;
    box-shadow: 0 2px 3px #71491c24;
    font-size: clamp(1rem, 1.65vw, 1.65rem);
    font-weight: 700;
    line-height: 1.15;
    overflow-wrap: anywhere;
}

.campaign-row:hover {
    background: #fff5df;
}

.campaign-row-arrow {
    box-sizing: content-box;
    width: 1rem;
    height: 1rem;
    margin-right: 0.3rem;
    padding-left: 0.5rem;
    border-left: 1px solid #b18447;
    color: #80530e;
}

.campaign-list-empty {
    padding: 1rem;
    border: 1px solid #b18447;
    border-radius: 0.55rem;
    background: #fff0d2c9;
    color: var(--muted-foreground);
    font-style: italic;
}

@media (min-width: 72rem) {
    .campaigns-columns {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .campaign-list {
        position: relative;
        margin-block: 1rem;
    }

    .campaign-list::before {
        position: absolute;
        inset: 0 auto 0 calc(-0.5 * clamp(1.25rem, 3vw, 2.75rem));
        width: 1px;
        min-height: 100%;
        background: #a7773c;
        content: '';
    }
}

.campaigns-columns--listing {
    grid-template-columns: minmax(0, 1fr);
}

.campaigns-columns--listing .campaign-list::before {
    content: none;
}
</style>
