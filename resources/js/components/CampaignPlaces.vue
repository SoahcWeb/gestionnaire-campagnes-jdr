<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Feather, MapPin, Sparkles } from '@lucide/vue';
import { computed, nextTick, ref, watchPostEffect } from 'vue';
import CampaignPlaceAiForm from '@/components/CampaignPlaceAiForm.vue';
import CampaignPlaceSheet from '@/components/CampaignPlaceSheet.vue';
import CampaignPlaceForm from '@/components/CampaignPlaceForm.vue';
import CampaignPlaceImage from '@/components/CampaignPlaceImage.vue';
import { Button } from '@/components/ui/button';
import { useCampaignGeneration } from '@/lib/campaignGeneration';
import { placeStatuses, placeTypes } from '@/lib/campaignPlaces';
import type {
    CampaignPlace,
    PlaceEditTab,
    PlaceNote,
    PlaceOption,
    PlaceProposal,
    PlaceSession,
    PlaceGenerationContext,
    PlaceRelations,
} from '@/lib/campaignPlaces';
import { campaignEntryUrl } from '@/lib/campaignNavigation';

const props = defineProps<{
    campaignId: number;
    placeId?: number;
    places: CampaignPlace[];
    characters: PlaceOption[];
    quests: { id: number; title: string }[];
    notes: PlaceNote[];
    sessions: PlaceSession[];
    createUrl: string | null;
    generateUrl: string | null;
    panelFrame?: string;
    defaultImage: string;
    artwork?: string;
    generationContext?: PlaceGenerationContext | null;
}>();

const editingId = ref<number>();
const editingTab = ref<PlaceEditTab>('general');
const mode = ref<'choice' | 'manual' | 'ai'>('choice');
const manualStarted = ref(false);
const saving = ref(false);
const { proposal, revision, busy, error, generate, clear } =
    useCampaignGeneration<PlaceProposal>();
const editorHeading = ref<HTMLElement>();
const editing = computed(() =>
    props.places.find(
        ({ id, update_url }) => id === editingId.value && update_url,
    ),
);
const formAction = computed(
    () => editing.value?.update_url ?? (props.placeId ? null : props.createUrl),
);
const selectedPlace = computed(() =>
    props.places.find(({ id }) => id === props.placeId),
);
const creationBanner = computed(() =>
    !props.placeId && props.artwork
        ? `/images/campaigns/places/banners/titre-creer-un-lieu-${props.artwork}.png`
        : undefined,
);
const loadedBanner = ref<string>();
const bannerImage = ref<HTMLImageElement>();
const bannerVisible = computed(
    () => !!creationBanner.value && loadedBanner.value === creationBanner.value,
);
watchPostEffect(() => {
    if (bannerImage.value?.complete && bannerImage.value.naturalWidth) {
        loadedBanner.value = creationBanner.value;
    }
});
const methods = [
    {
        mode: 'manual',
        asset: 'creation-manuelle',
        icon: Feather,
        title: 'Création manuelle',
        description: 'Renseignez vous-même les informations du lieu.',
        action: 'Créer manuellement',
    },
    {
        mode: 'ai',
        asset: 'generation-ia',
        icon: Sparkles,
        title: 'Générer avec l’IA',
        description:
            'Décrivez votre idée et obtenez une proposition adaptée à votre campagne.',
        action: 'Utiliser l’IA',
    },
] as const;

function showCreation() {
    void selectMode('choice');
    editorHeading.value?.scrollIntoView({ block: 'nearest' });
}

async function selectMode(value: typeof mode.value) {
    if (value === 'choice' && mode.value === 'ai') {
        if (
            proposal.value &&
            !window.confirm('Abandonner la proposition de lieu ?')
        )
            return;
        clear();
    }
    if (value === 'manual') manualStarted.value = true;
    mode.value = value;
    await nextTick();
    editorHeading.value?.focus({ preventScroll: true });
}

function cancelEdit() {
    clear();
    editingId.value = undefined;
    manualStarted.value = false;
    void selectMode('choice');
}
const relations = computed<PlaceRelations>(() => [
    {
        key: 'character_ids',
        label: 'Personnages et PNJ liés',
        options: props.characters,
    },
    {
        key: 'quest_ids',
        label: 'Quêtes liées',
        options: props.quests.map(({ id, title }) => ({ id, name: title })),
    },
    { key: 'neighbor_ids', label: 'Lieux voisins', options: props.places },
    {
        key: 'note_ids',
        label: 'Notes de séance',
        options: props.notes.map(({ id, public_text, private_text }) => ({
            id,
            name:
                (public_text || private_text || '').trim().slice(0, 65) ||
                `Note ${id}`,
        })),
    },
]);
const formRelations = computed(() =>
    relations.value.map((relation) =>
        relation.key === 'neighbor_ids'
            ? {
                  ...relation,
                  options: relation.options.filter(
                      ({ id }) => id !== editing.value?.id,
                  ),
              }
            : relation,
    ),
);

async function editPlace(place: CampaignPlace, tab: PlaceEditTab = 'general') {
    editingTab.value = tab;
    editingId.value = place.id;
    await nextTick();
    editorHeading.value?.focus({ preventScroll: true });
    editorHeading.value?.scrollIntoView({ block: 'start' });
}
</script>

<template>
    <section
        v-if="!placeId"
        class="chronicles-card campaign-place-list min-w-0"
        aria-labelledby="campaign-places-heading"
        :style="{ borderImageSource: panelFrame }"
    >
        <h2 id="campaign-places-heading" :class="{ 'text-center': !placeId }">
            Lieux de la campagne
        </h2>
        <div
            v-if="!places.length"
            class="place-empty mt-4 grid justify-items-center gap-3 text-center"
        >
            <img
                v-if="artwork"
                :src="`/images/campaigns/places/emblems/embleme-lieux-${artwork}.png`"
                class="w-full max-w-52"
                alt=""
            />
            <MapPin v-else class="size-10" aria-hidden="true" />
            <p>Aucun lieu enregistré.</p>
            <Button
                v-if="formAction && !selectedPlace"
                type="button"
                class="place-primary"
                @click="showCreation"
            >
                Créer un lieu
            </Button>
        </div>
        <ul v-else class="mt-4 grid gap-3">
            <li
                v-for="place in places"
                :id="`lieu-${place.id}`"
                :key="place.id"
                tabindex="-1"
                class="campaign-place grid min-w-0 grid-cols-[5rem_minmax(0,1fr)] items-start gap-2 rounded-md border p-3 wrap-anywhere sm:grid-cols-[7rem_minmax(0,1fr)]"
            >
                <CampaignPlaceImage
                    :src="place.image_url || defaultImage"
                    alt=""
                    class="row-span-3 rounded"
                />
                <h3>{{ place.name }}</h3>
                <div class="flex flex-wrap gap-2">
                    <span class="campaign-badge">{{
                        placeTypes[place.type ?? 'other']
                    }}</span>
                    <span
                        class="campaign-badge"
                        :data-tone="
                            place.status === 'undiscovered'
                                ? 'private'
                                : 'shared'
                        "
                    >
                        {{ placeStatuses[place.status ?? 'discovered'] }}
                    </span>
                </div>
                <Link
                    :href="campaignEntryUrl('places', campaignId, place.id)"
                    :aria-label="`Voir le lieu « ${place.name} »`"
                    :aria-current="placeId === place.id ? 'page' : undefined"
                    class="campaign-panel-action justify-self-start"
                >
                    Voir le lieu
                </Link>
            </li>
        </ul>
    </section>

    <CampaignPlaceSheet
        v-if="selectedPlace && !editing"
        :place="selectedPlace"
        :campaign-id="campaignId"
        :relations="relations"
        :notes="notes"
        :sessions="sessions"
        :panel-frame="panelFrame"
        :default-image="defaultImage"
        :artwork="artwork"
        @edit="editPlace(selectedPlace, $event)"
    />

    <section
        v-if="formAction"
        class="chronicles-card campaign-place-editor min-w-0 wrap-anywhere"
        :class="{
            'campaign-place-editor--compact':
                bannerVisible && mode === 'choice',
            'campaign-place-editor--detail': placeId,
        }"
        aria-labelledby="campaign-place-editor"
        :style="{ borderImageSource: panelFrame }"
    >
        <div
            class="place-editor-heading flex flex-wrap items-center gap-3"
            :class="{ 'place-editor-heading--create': !placeId }"
        >
            <h2
                id="campaign-place-editor"
                ref="editorHeading"
                tabindex="-1"
                class="scroll-mt-4"
                :class="placeId ? 'place-editor-title' : 'place-creation-title'"
            >
                <template v-if="placeId">
                    <MapPin class="size-5 shrink-0" aria-hidden="true" />
                    {{
                        editing
                            ? `Modifier « ${editing.name} »`
                            : selectedPlace?.name
                    }}
                </template>
                <template v-else>
                    <span :class="{ 'sr-only': bannerVisible }"
                        >Créer un lieu</span
                    >
                    <span
                        v-if="creationBanner"
                        v-show="bannerVisible"
                        class="place-creation-banner"
                        :data-artwork="artwork"
                    >
                        <img
                            :key="creationBanner"
                            ref="bannerImage"
                            :src="creationBanner"
                            alt=""
                            width="2172"
                            height="724"
                            @load="loadedBanner = creationBanner"
                            @error="loadedBanner = undefined"
                        />
                    </span>
                </template>
            </h2>
            <Button
                v-if="!selectedPlace && mode !== 'choice'"
                type="button"
                variant="outline"
                size="sm"
                class="ml-auto"
                :disabled="saving"
                @click="selectMode('choice')"
                >Changer de méthode</Button
            >
        </div>

        <template v-if="!selectedPlace && formAction">
            <div v-if="mode === 'choice'" class="place-methods mt-4 grid gap-3">
                <article
                    v-for="method in methods"
                    :key="method.mode"
                    class="place-method"
                    :class="{ 'place-method--illustrated': artwork }"
                    :style="
                        artwork
                            ? {
                                  backgroundImage: `url(/images/campaigns/places/backgrounds/bg-${method.asset}-${artwork}.png)`,
                              }
                            : undefined
                    "
                >
                    <div class="place-method-emblem">
                        <img
                            v-if="artwork"
                            :src="`/images/campaigns/places/emblems/embleme-${method.asset}-${artwork}.png`"
                            alt=""
                        />
                        <component
                            :is="method.icon"
                            v-else
                            aria-hidden="true"
                        />
                    </div>
                    <h3>{{ method.title }}</h3>
                    <p>{{ method.description }}</p>
                    <Button
                        type="button"
                        class="place-primary"
                        @click="selectMode(method.mode)"
                        >{{ method.action }}</Button
                    >
                </article>
            </div>
            <CampaignPlaceAiForm
                v-if="generationContext"
                v-show="mode === 'ai'"
                :context="generationContext"
                :busy="busy"
                :disabled="saving"
                :error="error"
                :has-proposal="!!proposal"
                @generate="generate(generateUrl, $event)"
            />
        </template>

        <CampaignPlaceForm
            v-if="formAction && (editing || manualStarted || proposal)"
            v-show="editing || mode === 'manual' || (mode === 'ai' && proposal)"
            :key="editing?.id ?? (proposal ? `ai-${revision}` : 'new')"
            :action="formAction"
            :place="editing"
            :initial-values="proposal"
            :generating="busy"
            @saving="saving = $event"
            :initial-tab="editingTab"
            :relations="formRelations"
            :default-image="defaultImage"
            @cancel="cancelEdit"
            @saved="cancelEdit"
        />
    </section>
</template>

<style scoped>
.campaign-place-editor {
    container: place-editor / inline-size;
}

.campaign-place-editor--detail {
    grid-column: 1 / -1;
}

section.campaign-place-editor.campaign-place-editor--compact {
    padding-block-start: 1rem;
}

.place-editor-heading:not(.place-editor-heading--create)::after {
    flex: 1;
    border-block-start: 1px solid var(--campaign-border);
    content: '';
}

.place-editor-heading:not(.place-editor-heading--create):has(button)::after {
    display: none;
}

.place-editor-title {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.3rem 0.7rem;
    border: 1px solid var(--campaign-border);
    border-radius: 0.4rem;
    background: color-mix(in srgb, var(--campaign-surface) 65%, #ca994b);
}

.place-creation-title {
    width: 100%;
    text-align: center;
}

.place-creation-banner {
    /* Keep the width of the PNG and trim only its transparent top and bottom. */
    --banner-height: 359;
    --banner-offset: -20.7%;
    position: relative;
    display: block;
    width: min(100%, 36rem);
    aspect-ratio: 2172 / var(--banner-height);
    margin-inline: auto;
    overflow: hidden;
}

.place-creation-banner[data-artwork='cthulhu'] {
    --banner-height: 338;
    --banner-offset: -21.8%;
}

.place-creation-banner[data-artwork='vampire'] {
    --banner-height: 394;
}

.place-creation-banner img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: auto;
    transform: translateY(var(--banner-offset));
    object-fit: contain;
}

.place-editor-heading--create + .place-methods {
    margin-top: 0.5rem;
}

.campaign-place-editor--compact .place-editor-heading--create + .place-methods {
    margin-top: 0.375rem;
}

.place-method {
    display: grid;
    grid-template-rows: auto auto 1fr auto;
    justify-items: center;
    align-items: start;
    gap: 0.6rem;
    min-width: 0;
    padding: 1rem 1rem clamp(2.75rem, 6cqi, 4rem);
    border: 1px solid var(--campaign-border);
    border-radius: 0.75rem;
    background-color: var(--campaign-surface);
    text-align: center;
}

.place-method--illustrated {
    border-color: transparent;
    background-position: center;
    background-repeat: no-repeat;
    background-size: 100% 100%;
}

.place-method h3 {
    font-size: clamp(1.35rem, 3.75cqi, 2.2rem);
}

.place-method p {
    max-width: 32ch;
    line-height: 1.4;
}

.place-method-emblem {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: clamp(0.35rem, 1.5cqi, 0.85rem);
    width: 100%;
}

.place-method-emblem::before,
.place-method-emblem::after {
    flex: 1;
    max-width: 5rem;
    border-block-start: 1px solid var(--campaign-border);
    content: '';
}

.place-method-emblem img {
    width: clamp(4.5rem, 11cqi, 6.5rem);
    aspect-ratio: 1;
    object-fit: contain;
}

@container place-editor (min-width: 31rem) {
    .place-methods {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .place-method {
        min-height: 34cqi;
    }
}
</style>
