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
import { computed } from 'vue';
import CampaignArtwork from '@/components/CampaignArtwork.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show, store } from '@/routes/campaigns';

defineProps<{
    campaigns: { id: number; name: string; frame: string | null }[];
    gameTypes: string[];
}>();

const page = usePage();
const canCreate = computed(() => page.props.auth.capabilities.create_campaign);
</script>

<template>
    <Head title="Campagnes" />
    <div class="chronicles chronicles-workspace campaigns-page">
        <div
            class="dashboard-parchment campaigns-parchment"
            style="
                background-image: url('/images/dashboard/parchment-dashboard-bg.png');
            "
        >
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
                        background-image: url('/images/dashboard/campaign-form-scroll.png');
                    "
                >
                    <h2 id="create-heading">Créer une campagne</h2>
                    <div class="chronicles-ornament" aria-hidden="true">✦</div>

                    <Form
                        v-bind="store.form()"
                        class="campaign-form"
                        :options="{
                            preserveScroll: 'errors',
                            preserveState: 'errors',
                        }"
                        reset-on-success
                        v-slot="{ errors, processing }"
                    >
                        <p
                            v-if="Object.keys(errors).length"
                            role="alert"
                            class="text-sm font-medium text-red-800"
                        >
                            Vérifiez les champs signalés.
                        </p>

                        <div class="grid gap-1">
                            <Label for="campaign-name"
                                ><Feather aria-hidden="true" /> Nom de la
                                campagne</Label
                            >
                            <Input
                                id="campaign-name"
                                name="name"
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

                        <div class="grid gap-1">
                            <Label for="campaign-game-type"
                                ><Layers aria-hidden="true" /> Style de
                                jeu</Label
                            >
                            <select
                                id="campaign-game-type"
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

                        <div class="grid gap-1">
                            <Label for="campaign-context"
                                ><ScrollText aria-hidden="true" /> Informations
                                utiles pour la création</Label
                            >
                            <textarea
                                id="campaign-context"
                                name="context"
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

                        <details :open="errors.description ? true : undefined">
                            <summary class="cursor-pointer text-sm">
                                Description (facultative)
                            </summary>
                            <Label for="campaign-description" class="sr-only"
                                >Description de la campagne</Label
                            >
                            <textarea
                                id="campaign-description"
                                name="description"
                                class="mt-2"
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
                        </details>

                        <Button
                            type="submit"
                            class="campaign-submit"
                            :disabled="processing"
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
                            >
                                <CampaignArtwork
                                    :campaign-id="campaign.id"
                                    :frame-id="campaign.frame"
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
    </div>
</template>

<style scoped>
.campaigns-page {
    --foreground: #301b0c;
    --muted-foreground: #644a2e;
    --ring: #80530e;
    font-family: Georgia, ui-serif, serif;
}

.campaigns-parchment {
    min-height: 100%;
}

.campaigns-columns {
    display: grid;
    gap: clamp(1.25rem, 3vw, 2.75rem);
    align-items: start;
}

.campaign-scroll {
    display: flex;
    min-width: 0;
    min-height: min-content;
    flex-direction: column;
    justify-content: center;
    aspect-ratio: 0.88;
    padding: max(4.2rem, 13%) 14%;
    background-position: center;
    background-repeat: no-repeat;
    background-size: 100% 100%;
}

.campaign-scroll h2 {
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
    gap: 0.85rem;
    min-width: 0;
}

.campaign-form label {
    gap: 0.55rem;
    font-size: 1rem;
    line-height: 1.2;
}

.campaign-form label svg {
    width: 1.15rem;
    height: 1.15rem;
    flex-shrink: 0;
    color: #825018;
}

.campaign-form :is(input, select, textarea) {
    display: block;
    width: 100%;
    min-width: 0;
    border: 1px solid #977042;
    border-radius: 0.4rem;
    background-color: #fff2d6ad;
    padding: 0.4rem 0.6rem;
    color: var(--foreground);
    font-size: 1rem;
}

.campaign-form textarea {
    resize: vertical;
}

.campaign-form textarea::placeholder {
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
