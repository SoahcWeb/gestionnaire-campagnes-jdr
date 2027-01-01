<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Dices,
    Users,
} from '@lucide/vue';
import { useMounted, useResizeObserver, useScroll } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import CampaignArtwork from '@/components/CampaignArtwork.vue';
import CampaignBannerLinks from '@/components/CampaignBannerLinks.vue';
import CampaignCreationWizard from '@/components/CampaignCreationWizard.vue';
import ChroniclesTab from '@/components/ChroniclesTab.vue';
import type DashboardCampaignCard from '@/components/DashboardCampaignCard.vue';
import PageBanner from '@/components/PageBanner.vue';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/campaigns';
import type { CampaignCreationOptions } from '@/types/campaign';

const props = defineProps<{
    campaigns: (InstanceType<
        typeof DashboardCampaignCard
    >['$props']['campaign'] & { players_count: number })[];
    gameTypes: string[];
    creationOptions: Record<string, CampaignCreationOptions>;
    generateUrl: string | null;
}>();

const page = usePage();
const canCreate = computed(() => page.props.auth.capabilities.create_campaign);
const mounted = useMounted();
const sessionDate = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long' });
const creationWizard = ref<InstanceType<typeof CampaignCreationWizard>>();
const campaignTrack = ref<HTMLUListElement>();
const { arrivedState, measure } = useScroll(campaignTrack);
useResizeObserver(campaignTrack, measure);
watch(
    () => props.campaigns.length,
    () => measure(),
    { flush: 'post' },
);

function scrollCampaigns(direction: 'left' | 'right') {
    const track = campaignTrack.value;
    if (!track || arrivedState[direction]) return;

    const [first, second] = track.children;
    if (!first || !second) return;

    const step =
        second.getBoundingClientRect().left -
        first.getBoundingClientRect().left;
    track.scrollBy({ left: direction === 'left' ? -step : step });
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
        <PageBanner
            class="campaigns-banner"
            title="Vos campagnes"
            subtitle="Vos mondes, vos héros, leurs aventures... réunis en un seul lieu."
        >
            <template #actions>
                <CampaignBannerLinks
                    aria-label="Raccourcis des campagnes"
                    :campaign-create-anchor="
                        canCreate ? '#create-heading' : undefined
                    "
                    campaign-list-anchor="#campaign-list-heading"
                    @create="creationWizard?.showFirstStep()"
                />
            </template>
        </PageBanner>

        <div class="campaigns-content">
            <section
                class="campaign-list"
                aria-labelledby="campaign-list-heading"
            >
                <div class="campaign-list-header">
                    <ChroniclesTab id="campaign-list-heading" tabindex="-1">
                        Campagnes en cours
                    </ChroniclesTab>
                    <div v-if="campaigns.length > 1" class="campaign-controls">
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            aria-label="Campagnes précédentes"
                            aria-controls="campaign-track"
                            :aria-disabled="arrivedState.left"
                            @click="scrollCampaigns('left')"
                        >
                            <ChevronLeft
                                aria-hidden="true"
                                class="size-5"
                                :stroke-width="3"
                            />
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            aria-label="Campagnes suivantes"
                            aria-controls="campaign-track"
                            :aria-disabled="arrivedState.right"
                            @click="scrollCampaigns('right')"
                        >
                            <ChevronRight
                                aria-hidden="true"
                                class="size-5"
                                :stroke-width="3"
                            />
                        </Button>
                    </div>
                </div>
                <p v-if="!campaigns.length" class="campaign-list-empty">
                    Vous n’avez encore aucune campagne.
                </p>
                <ul
                    v-else
                    id="campaign-track"
                    ref="campaignTrack"
                    class="campaign-track"
                    role="list"
                >
                    <li v-for="campaign in campaigns" :key="campaign.id">
                        <Link
                            :href="show(campaign.id)"
                            class="campaign-row"
                            :data-standalone="
                                campaign.theme === 'starwars' &&
                                !campaign.frame_image
                                    ? ''
                                    : undefined
                            "
                        >
                            <div class="campaign-row-content">
                                <div class="campaign-row-panel">
                                    <CampaignArtwork
                                        :campaign-id="campaign.id"
                                        :image-url="campaign.image_url"
                                        :frame-id="campaign.frame"
                                        :frame-image="campaign.frame_image"
                                        :theme="campaign.theme"
                                    />
                                    <div class="campaign-row-copy">
                                        <ul>
                                            <li>
                                                <Dices aria-hidden="true" />
                                                <span
                                                    ><span class="sr-only"
                                                        >Système de jeu : </span
                                                    >{{
                                                        campaign.game_type ??
                                                        'Non renseigné'
                                                    }}</span
                                                >
                                            </li>
                                            <li>
                                                <Users aria-hidden="true" />
                                                <span
                                                    >{{
                                                        campaign.players_count
                                                    }}
                                                    {{
                                                        campaign.players_count >
                                                        1
                                                            ? 'joueurs'
                                                            : 'joueur'
                                                    }}</span
                                                >
                                            </li>
                                            <li
                                                v-if="
                                                    mounted &&
                                                    campaign.next_session_at
                                                "
                                            >
                                                <CalendarDays
                                                    aria-hidden="true"
                                                />
                                                <span class="sr-only"
                                                    >Prochaine séance :
                                                </span>
                                                <time
                                                    :datetime="
                                                        campaign.next_session_at
                                                    "
                                                    >{{
                                                        sessionDate.format(
                                                            new Date(
                                                                campaign.next_session_at,
                                                            ),
                                                        )
                                                    }}</time
                                                >
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <h3
                                    class="campaign-row-heading"
                                    :title="campaign.name"
                                >
                                    {{ campaign.name }}
                                </h3>
                            </div>
                        </Link>
                    </li>
                </ul>
            </section>

            <section
                v-if="canCreate"
                class="campaign-create"
                aria-labelledby="create-heading"
            >
                <ChroniclesTab
                    id="create-heading"
                    class="campaign-create-heading"
                    tabindex="-1"
                >
                    Créer une campagne
                </ChroniclesTab>

                <CampaignCreationWizard
                    ref="creationWizard"
                    :game-types="gameTypes"
                    :creation-options="creationOptions"
                    :generate-url="generateUrl"
                />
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
    min-width: 0;
    padding: 0 clamp(0.75rem, 2.6vw, 3rem) clamp(3rem, 5vw, 6rem);
    border: 1px solid #ad7940;
    border-radius: 0.875rem;
    box-shadow: 0 4px 12px #080c1490;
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

.campaigns-page > :is(header, .campaigns-content) {
    position: relative;
    z-index: 1;
}

.campaigns-banner {
    --page-banner-end-trim: -4cqi;
}

@media (min-aspect-ratio: 1/1) {
    .campaigns-background {
        background-position: center bottom;
    }
}

.campaigns-content {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: clamp(0.9rem, 1.8vw, 1.65rem);
}

.campaign-create {
    container-type: inline-size;
    display: grid;
    gap: 1rem;
    width: min(100%, 72rem);
    margin-inline: auto;
    min-width: 0;
}

.campaign-create-heading {
    width: min(100%, 19.5rem);
    max-width: 100%;
    margin-inline: 0;
    white-space: nowrap;
}

.campaign-list {
    --carousel-night: #142231;
    --carousel-gold: #d6a957;
    --carousel-gold-text: #efc575;
    --carousel-gold-highlight: #ffe0a2;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: clamp(0.75rem, 2vw, 1.25rem);
    width: min(100%, 72rem);
    min-width: 0;
    margin-inline: auto;
}

.campaign-list-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.campaign-list-header > .chronicles-tab {
    margin-inline: 0;
}

.campaign-controls {
    display: flex;
    gap: 0.4rem;
    margin-inline-start: auto;
}

.campaign-controls button {
    width: 2.75rem;
    height: 2.75rem;
    border: 2px solid var(--carousel-gold);
    background: var(--carousel-night);
    color: var(--carousel-gold-text);
    box-shadow: 0 2px 4px #0e182666;
    transition-property: background-color, border-color, box-shadow;
}

.campaign-controls button:hover:not([aria-disabled='true']) {
    border-color: var(--carousel-gold-highlight);
    background: #263d55;
}

.campaign-controls button:active:not([aria-disabled='true']) {
    background: #1d3043;
    box-shadow: inset 0 2px 4px #080f19b3;
}

.campaign-controls button[aria-disabled='true'] {
    border-color: #a68c61;
    background: #35404b;
    color: #cdb68e;
    box-shadow: none;
}

.campaign-controls button:focus-visible {
    outline: 2px solid var(--carousel-night);
    outline-offset: 3px;
}

@media (prefers-reduced-motion: reduce) {
    .campaign-controls button {
        transition: none;
    }
}

.campaign-track {
    --track-gap: 0.75rem;
    --track-parchment: #fff0d2;
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: 100%;
    gap: var(--track-gap);
    min-width: 0;
    overflow-x: auto;
    padding: 4px;
    scroll-padding-inline: 4px;
    scroll-snap-type: x mandatory;
    scrollbar-color: var(--carousel-night) var(--track-parchment);
    scrollbar-width: thin;
}

@supports selector(::-webkit-scrollbar-thumb) {
    @media (forced-colors: none) {
        .campaign-track {
            /* Chromium uses the pseudo-elements when native styling is auto. */
            scrollbar-color: auto;
            scrollbar-width: auto;
        }

        .campaign-track::-webkit-scrollbar {
            height: 10px;
        }

        .campaign-track::-webkit-scrollbar-track {
            border-radius: 999px;
            background: var(--track-parchment);
        }

        .campaign-track::-webkit-scrollbar-thumb {
            border: 2px solid var(--carousel-gold);
            border-radius: 999px;
            background: var(--carousel-night);
        }

        .campaign-track::-webkit-scrollbar-thumb:hover {
            border-color: #ffe0a2;
        }
    }
}

.campaign-track > li {
    min-width: 0;
    scroll-snap-align: start;
}

@media (prefers-reduced-motion: no-preference) {
    .campaign-track {
        scroll-behavior: smooth;
    }
}

.campaign-row {
    --artwork-ratio: 1586 / 992;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-items: center;
    width: 100%;
    height: 100%;
    padding: clamp(0.5rem, 1vw, 0.8rem);
    border: 3px double var(--carousel-gold);
    border-radius: 0.75rem;
    background: var(--carousel-night);
    color: var(--foreground);
    box-shadow: 0 2px 3px #71491c24;
}

.campaign-row[data-standalone] {
    --artwork-ratio: 1448 / 1086;
}

.campaign-row-content {
    display: grid;
    grid-template-rows: minmax(0, 1fr) auto;
    gap: 0.3rem;
    aspect-ratio: var(--artwork-ratio);
}

.campaign-row-panel {
    position: relative;
    justify-self: center;
    height: 100%;
    max-width: 100%;
    aspect-ratio: var(--artwork-ratio);
    container-type: inline-size;
}

.campaign-row-copy {
    position: absolute;
    z-index: 3;
    inset-block-start: 53%;
    inset-inline-start: 11%;
    color: #301b0c;
    text-align: left;
}

.campaign-row[data-standalone] .campaign-row-copy {
    inset-block-start: 67%;
    inset-inline-start: 14%;
}

.campaign-row-heading {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    overflow-wrap: anywhere;
    color: var(--carousel-gold-text);
    font-family: var(--font-heading);
    font-size: clamp(0.75rem, 1.15vw, 1.1rem);
    font-weight: 700;
    line-height: 1.15;
    text-align: center;
}

.campaign-row-copy ul {
    display: grid;
    row-gap: clamp(0.125rem, 2.15cqi, 0.4375rem);
    font-size: clamp(0.5rem, 5.3cqi, 1rem);
    line-height: 1.08;
}

.campaign-row[data-standalone] .campaign-row-copy ul {
    row-gap: clamp(0.125rem, 1.2cqi, 0.25rem);
    font-size: clamp(0.5rem, 4.35cqi, 0.875rem);
}

.campaign-row-copy li {
    display: flex;
    align-items: center;
    column-gap: clamp(0.1875rem, 2.15cqi, 0.375rem);
    white-space: nowrap;
}

.campaign-row-copy svg {
    width: 1.08em;
    height: 1.08em;
    flex-shrink: 0;
}

@media (hover: hover) {
    .campaign-row:hover {
        border-color: var(--carousel-gold-highlight);
        box-shadow:
            0 0 4px #d6a95780,
            inset 0 0 8px #d6a95726;
    }
}

.campaign-row:focus-visible {
    border-color: var(--carousel-gold-highlight);
    outline: 2px solid var(--carousel-night);
    outline-offset: 1px;
}

.campaign-list-empty {
    width: min(100%, 38rem);
    padding: 1rem;
    border: 1px solid #b18447;
    border-radius: 0.55rem;
    background: #fff0d2c9;
    color: var(--muted-foreground);
    font-style: italic;
    text-align: center;
}

@media (min-width: 40rem) {
    .campaign-track {
        grid-auto-columns: calc((100% - var(--track-gap)) / 2);
    }
}

@media (min-width: 64rem) {
    .campaign-track {
        grid-auto-columns: calc((100% - 2 * var(--track-gap)) / 3);
    }
}
</style>
