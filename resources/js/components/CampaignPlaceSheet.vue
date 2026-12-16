<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Clipboard, LoaderCircle, Pencil, Sparkles, Upload } from '@lucide/vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import CampaignPlaceCard from '@/components/CampaignPlaceCard.vue';
import CampaignPlaceActivityDialog from '@/components/CampaignPlaceActivityDialog.vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { campaignEntryUrl, campaignSections } from '@/lib/campaignNavigation';
import {
    placeBannerUrl,
    placeInteractionFields,
    placeMarbleUrl,
    placePrivateFields,
    placePublicFields,
    placeSheetBackgroundUrl,
    placeStatuses,
    placeTypes,
} from '@/lib/campaignPlaces';
import type {
    CampaignPlace,
    PlaceEditTab,
    PlaceNote,
    PlaceRelations,
    PlaceSession,
} from '@/lib/campaignPlaces';

const props = defineProps<{
    place: CampaignPlace;
    campaignId: number;
    relations: PlaceRelations;
    notes: PlaceNote[];
    sessions: PlaceSession[];
    panelFrame?: string;
    defaultImage: string;
    artwork?: string;
}>();
defineEmits<{ edit: [tab: PlaceEditTab] }>();

const sheetBackground = computed(() => placeSheetBackgroundUrl(props.artwork));
const bannerImage = computed(() => props.place.image_url || props.defaultImage);
const gm = computed(() => Boolean(props.place.update_url));
const imageInput = ref<HTMLInputElement>();
const uploadingImage = ref(false);
const tabs = [
    { key: 'interactions', label: 'Interactions et indices' },
    { key: 'secrets', label: 'Secrets du MJ' },
    { key: 'links', label: 'Liens' },
    { key: 'visits', label: 'Visites' },
];
const tab = ref('interactions');
const activity = ref<'visit' | 'note' | null>(null);
const confirmation = ref('');
const copyMessage = ref('');
const links = computed(() =>
    props.relations.map((relation) => ({
        ...relation,
        options: relation.options.filter(({ id }) =>
            props.place.details?.[relation.key]?.some(
                (entry) => Number(entry) === id,
            ),
        ),
    })),
);
const characters = computed(
    () => links.value.find(({ key }) => key === 'character_ids')?.options ?? [],
);
const dateFormat = new Intl.DateTimeFormat('fr', {
    dateStyle: 'medium',
    timeStyle: 'short',
});
const visits = computed(() =>
    [...(props.place.details?.visits ?? [])]
        .reverse()
        .map((visit) =>
            typeof visit === 'string'
                ? { date: visit, group: null, session_id: null, comment: null }
                : visit,
        ),
);
const quickNotes = computed(() =>
    props.notes.filter(
        ({ campaign_place_id }) => campaign_place_id === props.place.id,
    ),
);
const legacyNotes = computed(() =>
    [...(props.place.private_details?.quick_notes ?? [])].reverse(),
);
const hasInteractions = computed(() =>
    Object.keys(placeInteractionFields).some(
        (field) =>
            props.place.details?.[field as keyof typeof placeInteractionFields],
    ),
);

function uploadPlaceImage(event: Event) {
    const input = event.currentTarget as HTMLInputElement;
    const image = input.files?.[0];
    const updateUrl = props.place.update_url;
    input.value = '';
    if (!image || !updateUrl || uploadingImage.value) return;

    uploadingImage.value = true;
    const uploadFailed = () => {
        toast.error('Impossible d’importer l’image du lieu.');
        return false;
    };

    router.post(
        updateUrl,
        { _method: 'PUT', image_file: image },
        {
            errorBag: `place-${props.place.id}`,
            preserveScroll: true,
            onSuccess: () => toast.success('Image du lieu enregistrée.'),
            onError: (errors) =>
                toast.error(
                    errors.image_file ??
                        'Impossible d’importer l’image du lieu.',
                ),
            onHttpException: uploadFailed,
            onNetworkError: uploadFailed,
            onFinish: () => {
                uploadingImage.value = false;
            },
        },
    );
}

function requestPlaceImageGeneration() {
    toast.info('La génération d’images de lieux par IA est indisponible.');
}

function noteUrl(id: number) {
    return campaignSections.notes.route.url(props.campaignId) + '#note-' + id;
}

function sessionLabel(id?: number | null) {
    const session = props.sessions.find((item) => item.id === Number(id));
    return session
        ? `Séance du ${dateFormat.format(new Date(session.played_at))}`
        : undefined;
}

function formatDate(value: string) {
    return value.length === 10
        ? new Intl.DateTimeFormat('fr', { dateStyle: 'medium' }).format(
              new Date(value + 'T12:00:00'),
          )
        : dateFormat.format(new Date(value));
}

function activitySaved(kind: 'visit' | 'note', visibility?: string) {
    tab.value =
        kind === 'visit'
            ? 'visits'
            : visibility === 'public'
              ? 'interactions'
              : 'secrets';
    confirmation.value =
        kind === 'visit' ? 'Visite enregistrée.' : 'Note enregistrée.';
}

async function copyDescription() {
    if (!props.place.description) return;
    try {
        await navigator.clipboard.writeText(props.place.description);
        copyMessage.value = 'Description copiée.';
    } catch {
        copyMessage.value =
            'Copie indisponible. Vous pouvez sélectionner le texte.';
    }
}
</script>

<template>
    <div class="place-sheet">
        <header class="sheet-hero" :data-artwork="artwork ?? 'dnd5e'">
            <img
                :src="placeMarbleUrl(artwork)"
                class="sheet-hero-marble"
                alt=""
            />
            <div class="sheet-hero-art">
                <div class="sheet-hero-illustration">
                    <img :src="bannerImage" class="sheet-hero-photo" alt="" />
                </div>
                <img
                    :src="placeBannerUrl(artwork)"
                    class="sheet-hero-frame"
                    width="2172"
                    height="724"
                    alt=""
                />
                <div
                    v-if="gm"
                    class="sheet-hero-image-actions"
                    role="group"
                    aria-label="Image du lieu"
                >
                    <input
                        ref="imageInput"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        hidden
                        @change="uploadPlaceImage"
                    />
                    <TooltipProvider>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    type="button"
                                    size="icon"
                                    class="sheet-image-action rounded-full shadow-sm"
                                    aria-label="Importer une image"
                                    :aria-disabled="uploadingImage"
                                    :aria-busy="uploadingImage"
                                    @click="
                                        !uploadingImage && imageInput?.click()
                                    "
                                >
                                    <LoaderCircle
                                        v-if="uploadingImage"
                                        class="motion-safe:animate-spin"
                                        aria-hidden="true"
                                    />
                                    <Upload v-else aria-hidden="true" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Importer une image</TooltipContent>
                        </Tooltip>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    type="button"
                                    size="icon"
                                    class="sheet-image-action rounded-full shadow-sm"
                                    aria-label="Générer une image"
                                    @click="requestPlaceImageGeneration"
                                >
                                    <Sparkles aria-hidden="true" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Générer une image</TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
            </div>
            <div class="sheet-hero-content">
                <h1>{{ place.name }}</h1>
                <div class="chronicles-ornament my-2" aria-hidden="true">✦</div>
                <ul class="sheet-badges">
                    <li>{{ placeTypes[place.type ?? 'other'] }}</li>
                    <li v-if="place.details?.region">
                        {{ place.details.region }}
                    </li>
                    <li>{{ placeStatuses[place.status ?? 'discovered'] }}</li>
                    <li>Visible aux joueurs</li>
                </ul>
            </div>
        </header>

        <section
            class="place-cards-background"
            aria-label="Informations du lieu"
        >
            <img
                v-if="sheetBackground"
                :src="sheetBackground"
                class="sheet-background"
                alt=""
            />
            <div class="place-cards-content">
                <div v-if="gm" class="flex justify-end">
                    <Button
                        class="place-primary"
                        type="button"
                        @click="$emit('edit', 'general')"
                    >
                        <Pencil aria-hidden="true" /> Modifier le lieu
                    </Button>
                </div>
                <div class="sheet-columns">
                    <div class="sheet-stack">
                        <CampaignPlaceCard
                            title="Description publique"
                            frame="summary"
                            :system="artwork"
                            :fallback-frame="panelFrame"
                        >
                            <p class="whitespace-pre-wrap">
                                {{
                                    place.summary ||
                                    'Aucune description publique renseignée.'
                                }}
                            </p>
                        </CampaignPlaceCard>
                        <CampaignPlaceCard
                            title="Description à lire aux joueurs"
                            frame="readAloud"
                            :system="artwork"
                            :fallback-frame="panelFrame"
                        >
                            <template #actions>
                                <Button
                                    v-if="place.description"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="copyDescription"
                                >
                                    <Clipboard aria-hidden="true" /> Copier
                                </Button>
                            </template>
                            <p class="whitespace-pre-wrap">
                                {{
                                    place.description ||
                                    'Aucun texte à lire renseigné.'
                                }}
                            </p>
                            <p v-if="copyMessage" role="status" class="text-sm">
                                {{ copyMessage }}
                            </p>
                        </CampaignPlaceCard>
                        <CampaignPlaceCard
                            title="Ambiance et accès"
                            frame="atmosphere"
                            :system="artwork"
                            :fallback-frame="panelFrame"
                        >
                            <dl
                                v-if="
                                    place.details?.ambience ||
                                    place.details?.sensory_details ||
                                    place.details?.access
                                "
                                class="sheet-facts"
                            >
                                <template
                                    v-for="(label, field) in placePublicFields"
                                    :key="field"
                                >
                                    <div v-if="place.details?.[field]">
                                        <dt>{{ label }}</dt>
                                        <dd class="whitespace-pre-wrap">
                                            {{ place.details[field] }}
                                        </dd>
                                    </div>
                                </template>
                            </dl>
                            <p v-else>
                                Aucun détail d’ambiance ou d’accès renseigné.
                            </p>
                        </CampaignPlaceCard>
                        <CampaignPlaceCard
                            title="Points d’intérêt"
                            frame="points"
                            :system="artwork"
                            :fallback-frame="panelFrame"
                        >
                            <ul
                                v-if="place.details?.points_of_interest?.length"
                                class="sheet-list"
                            >
                                <li
                                    v-for="(point, index) in place.details
                                        .points_of_interest"
                                    :key="index"
                                >
                                    <strong>{{ point.name }}</strong>
                                    <p
                                        v-if="point.description"
                                        class="whitespace-pre-wrap"
                                    >
                                        {{ point.description }}
                                    </p>
                                </li>
                            </ul>
                            <p v-else>Aucun point d’intérêt renseigné.</p>
                        </CampaignPlaceCard>
                    </div>
                    <div class="sheet-stack">
                        <CampaignPlaceCard
                            v-if="gm"
                            title="Repères du maître du jeu"
                            frame="gm"
                            :system="artwork"
                            :fallback-frame="panelFrame"
                            private
                        >
                            <dl
                                v-if="
                                    place.private_details?.moment ||
                                    place.private_details?.event ||
                                    place.private_details?.notes
                                "
                                class="sheet-facts"
                            >
                                <div v-if="place.private_details.moment">
                                    <dt>Moment</dt>
                                    <dd class="whitespace-pre-wrap">
                                        {{ place.private_details.moment }}
                                    </dd>
                                </div>
                                <div v-if="place.private_details.event">
                                    <dt>Événement</dt>
                                    <dd class="whitespace-pre-wrap">
                                        {{ place.private_details.event }}
                                    </dd>
                                </div>
                                <div v-if="place.private_details.notes">
                                    <dt>Notes du maître du jeu</dt>
                                    <dd class="whitespace-pre-wrap">
                                        {{ place.private_details.notes }}
                                    </dd>
                                </div>
                            </dl>
                            <p v-else>
                                Aucun repère du maître du jeu renseigné.
                            </p>
                        </CampaignPlaceCard>
                        <CampaignPlaceCard
                            v-if="gm"
                            title="Dangers et obstacles"
                            frame="dangers"
                            :system="artwork"
                            :fallback-frame="panelFrame"
                            private
                        >
                            <p class="whitespace-pre-wrap">
                                {{
                                    place.private_details?.dangers ||
                                    'Aucun danger privé renseigné.'
                                }}
                            </p>
                        </CampaignPlaceCard>
                        <CampaignPlaceCard
                            title="PNJ présents"
                            frame="characters"
                            :system="artwork"
                            :fallback-frame="panelFrame"
                        >
                            <ul v-if="characters.length" class="sheet-list">
                                <li
                                    v-for="character in characters"
                                    :id="`pnj-${character.id}`"
                                    :key="character.id"
                                    tabindex="-1"
                                >
                                    <strong>{{ character.name }}</strong>
                                    <p
                                        v-if="gm && character.description"
                                        class="whitespace-pre-wrap"
                                    >
                                        {{ character.description }}
                                    </p>
                                </li>
                            </ul>
                            <p v-else>Aucun PNJ associé à ce lieu.</p>
                        </CampaignPlaceCard>
                    </div>
                </div>

                <TabsRoot
                    v-model="tab"
                    class="chronicles-card sheet-card min-w-0"
                    :style="{ borderImageSource: panelFrame }"
                >
                    <div class="sheet-card-heading">
                        <TabsList
                            aria-label="Informations complémentaires du lieu"
                            class="sheet-tabs"
                        >
                            <template v-for="item in tabs" :key="item.key">
                                <TabsTrigger
                                    v-if="item.key !== 'secrets' || gm"
                                    :value="item.key"
                                    @click="tab = item.key"
                                >
                                    {{ item.label }}
                                </TabsTrigger>
                            </template>
                        </TabsList>
                        <div
                            v-if="place.activity_url"
                            class="flex flex-wrap gap-2"
                        >
                            <Button
                                type="button"
                                class="place-primary"
                                @click="activity = 'visit'"
                            >
                                Marquer comme visité
                            </Button>
                            <Button
                                type="button"
                                class="place-primary"
                                @click="activity = 'note'"
                            >
                                Note rapide
                            </Button>
                        </div>
                    </div>
                    <p v-if="confirmation" role="status">{{ confirmation }}</p>
                    <CampaignPlaceActivityDialog
                        v-if="place.activity_url"
                        v-model="activity"
                        :action="place.activity_url"
                        :sessions="sessions"
                        :system="artwork"
                        @saved="activitySaved"
                    />
                    <TabsContent value="interactions" class="grid gap-3">
                        <Button
                            v-if="gm"
                            type="button"
                            variant="outline"
                            class="justify-self-start"
                            @click="$emit('edit', 'description')"
                            >Modifier les interactions</Button
                        >
                        <template
                            v-for="(label, field) in placeInteractionFields"
                            :key="field"
                        >
                            <div v-if="place.details?.[field]">
                                <h3>{{ label }}</h3>
                                <p class="whitespace-pre-wrap">
                                    {{ place.details[field] }}
                                </p>
                            </div>
                        </template>
                        <p v-if="!hasInteractions">
                            Aucune interaction ni aucun indice public renseigné.
                        </p>
                        <div v-if="gm && place.private_details?.clues">
                            <h3>Indices du MJ (privé)</h3>
                            <p class="whitespace-pre-wrap">
                                {{ place.private_details.clues }}
                            </p>
                        </div>
                        <template v-for="note in quickNotes" :key="note.id">
                            <div v-if="note.public_text">
                                <Link :href="noteUrl(note.id)" class="underline"
                                    >Note du
                                    {{ formatDate(note.created_at) }}</Link
                                >
                                <p v-if="sessionLabel(note.game_session_id)">
                                    {{ sessionLabel(note.game_session_id) }}
                                </p>
                                <p class="whitespace-pre-wrap">
                                    {{ note.public_text }}
                                </p>
                            </div>
                        </template>
                    </TabsContent>
                    <TabsContent v-if="gm" value="secrets" class="grid gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            class="justify-self-start"
                            @click="$emit('edit', 'secrets')"
                            >Modifier les informations privées</Button
                        >
                        <div
                            v-for="field in [
                                'secrets',
                                'clues',
                                'notes',
                                'dangers',
                            ] as const"
                            :key="field"
                        >
                            <h3>{{ placePrivateFields[field] }}</h3>
                            <p class="whitespace-pre-wrap">
                                {{
                                    place.private_details?.[field] ||
                                    'Aucune information renseignée.'
                                }}
                            </p>
                        </div>
                        <h3
                            v-if="
                                legacyNotes.length ||
                                quickNotes.some(
                                    ({ private_text }) => private_text,
                                )
                            "
                        >
                            Notes rapides privées
                        </h3>
                        <ul class="sheet-list">
                            <template v-for="note in quickNotes" :key="note.id">
                                <li v-if="note.private_text">
                                    <Link
                                        :href="noteUrl(note.id)"
                                        class="underline"
                                        >Note du
                                        {{ formatDate(note.created_at) }}</Link
                                    >
                                    <p
                                        v-if="
                                            sessionLabel(note.game_session_id)
                                        "
                                    >
                                        {{ sessionLabel(note.game_session_id) }}
                                    </p>
                                    <p class="whitespace-pre-wrap">
                                        {{ note.private_text }}
                                    </p>
                                </li>
                            </template>
                            <li
                                v-for="(note, index) in legacyNotes"
                                :key="'legacy-' + index"
                            >
                                <time :datetime="note.date">{{
                                    formatDate(note.date)
                                }}</time>
                                <p class="whitespace-pre-wrap">
                                    {{ note.text }}
                                </p>
                            </li>
                        </ul>
                    </TabsContent>
                    <TabsContent value="links" class="grid gap-3">
                        <Button
                            v-if="gm"
                            type="button"
                            variant="outline"
                            class="justify-self-start"
                            @click="$emit('edit', 'links')"
                            >Modifier les associations</Button
                        >
                        <template v-for="relation in links" :key="relation.key">
                            <div v-if="relation.options.length">
                                <h3>{{ relation.label }}</h3>
                                <ul class="list-inside list-disc">
                                    <li
                                        v-for="option in relation.options"
                                        :key="option.id"
                                    >
                                        <a
                                            v-if="
                                                relation.key === 'character_ids'
                                            "
                                            :href="`#pnj-${option.id}`"
                                            class="underline"
                                            >{{ option.name }}</a
                                        >
                                        <Link
                                            v-else-if="
                                                relation.key === 'note_ids'
                                            "
                                            :href="noteUrl(option.id)"
                                            class="underline"
                                            >{{ option.name }}</Link
                                        >
                                        <Link
                                            v-else
                                            :href="
                                                campaignEntryUrl(
                                                    relation.key ===
                                                        'neighbor_ids'
                                                        ? 'places'
                                                        : 'quests',
                                                    campaignId,
                                                    option.id,
                                                )
                                            "
                                            class="underline"
                                            >{{ option.name }}</Link
                                        >
                                    </li>
                                </ul>
                            </div>
                        </template>
                        <p v-if="!links.some(({ options }) => options.length)">
                            Aucun élément associé.
                        </p>
                    </TabsContent>
                    <TabsContent value="visits">
                        <ul v-if="visits.length" class="sheet-list">
                            <li v-for="(visit, index) in visits" :key="index">
                                <time
                                    :datetime="visit.date"
                                    class="font-semibold"
                                    >{{ formatDate(visit.date) }}</time
                                >
                                <p v-if="visit.group">
                                    Groupe {{ visit.group }}
                                </p>
                                <p v-if="sessionLabel(visit.session_id)">
                                    {{ sessionLabel(visit.session_id) }}
                                </p>
                                <p
                                    v-if="visit.comment"
                                    class="whitespace-pre-wrap"
                                >
                                    {{ visit.comment }}
                                </p>
                            </li>
                        </ul>
                        <p v-else>Aucune visite datée dans l’historique.</p>
                    </TabsContent>
                </TabsRoot>
            </div>
        </section>
    </div>
</template>

<style scoped>
.place-cards-content,
.sheet-columns,
.sheet-stack {
    display: grid;
    min-width: 0;
    gap: clamp(1.25rem, 2cqi, 1.5rem);
    align-content: start;
}

.place-sheet {
    display: flex;
    flex: 1;
    min-width: 0;
    flex-direction: column;
}

.place-cards-background {
    display: grid;
    isolation: isolate;
    flex: 1;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    border: 0;
    border-radius: 0;
    background: radial-gradient(
        ellipse at 30% 25%,
        var(--campaign-surface),
        color-mix(in srgb, var(--campaign-surface) 72%, #c89659)
    );
}

.place-cards-content {
    grid-area: 1 / 1;
    min-width: 0;
    padding: clamp(0.85rem, 4.2cqi, 3.5rem);
}

.sheet-background {
    grid-area: 1 / 1;
    align-self: end;
    z-index: -1;
    width: 100%;
    height: auto;
    pointer-events: none;
}

.place-sheet .chronicles-card {
    min-width: 0;
    padding: clamp(1.25rem, 2.4cqi, 1.75rem);
    overflow-wrap: anywhere;
}

.sheet-hero {
    position: relative;
    display: grid;
    align-items: center;
    isolation: isolate;
    width: 100%;
    min-width: 0;
    max-width: 2172px;
    margin-inline: auto;
    color: #382614;
}

.sheet-hero-marble {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    pointer-events: none;
}

.sheet-hero-art {
    --illustration-top: 10%;
    --illustration-bottom: 11%;
    --illustration-right: 4.5%;
    position: relative;
    z-index: 0;
    min-width: 0;
    /* Keep a visible marble edge even where the ornaments reach the PNG bounds. */
    transform: scale(0.94);
    pointer-events: none;
}

.sheet-hero-art,
.sheet-hero-content {
    grid-area: 1 / 1;
}

.sheet-hero-frame {
    position: relative;
    z-index: 1;
    display: block;
    width: 100%;
    height: auto;
}

.sheet-hero-illustration {
    position: absolute;
    inset-block-start: var(--illustration-top);
    inset-inline-end: var(--illustration-right);
    /* The 3:1 frame converts the available height to one third of its width. */
    width: calc(
        (100% - var(--illustration-top) - var(--illustration-bottom)) * 1024 /
            1800
    );
    aspect-ratio: 1024 / 600;
    mask-image: linear-gradient(
        to right,
        transparent,
        rgb(0 0 0 / 45%) 14%,
        black 32%
    );
}

.sheet-hero[data-artwork='dnd5e'] .sheet-hero-art {
    --illustration-bottom: 8%;
    --illustration-right: 3.5%;
}

.sheet-hero[data-artwork='vampire'] .sheet-hero-art {
    --illustration-top: 9%;
    --illustration-bottom: 9%;
    --illustration-right: 3.5%;
}

.sheet-hero-photo {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;
}

.sheet-hero-image-actions {
    position: absolute;
    z-index: 2;
    inset-inline-end: 10%;
    inset-block-start: 18%;
    display: flex;
    gap: 8px;
    pointer-events: auto;
}

.sheet-image-action {
    width: clamp(2rem, 8cqi, 2.75rem);
    height: clamp(2rem, 8cqi, 2.75rem);
    border: 1px solid var(--campaign-border);
}

.sheet-image-action[aria-disabled='true'] {
    cursor: wait;
}

.sheet-hero-content {
    --place-content-inset: 8cqi;
    --place-content-shift: 40px;
    position: relative;
    z-index: 2;
    min-width: 0;
    padding-block: 0.75rem;
    padding-inline: calc(
            clamp(1rem, var(--place-content-inset), 6rem) +
                var(--place-content-shift)
        )
        clamp(1rem, 6cqi, 6rem);
    overflow-wrap: anywhere;
}

.sheet-hero[data-artwork='cthulhu'] .sheet-hero-content {
    --place-content-inset: 9cqi;
}

.sheet-hero[data-artwork='vampire'] .sheet-hero-content {
    --place-content-inset: 9.5cqi;
}

.sheet-hero h1 {
    font-size: clamp(1.5rem, 3.8cqi, 3.5rem);
}

.sheet-hero-content .chronicles-ornament {
    /* Measure the reduction against the width before the added inset. */
    width: calc((100% + var(--place-content-shift)) * 0.65);
    max-width: 100%;
    color: inherit;
}

.sheet-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
}

.sheet-badges li {
    padding: 0.2rem 0.65rem;
    border: 1px solid var(--campaign-border);
    border-radius: 0.5rem;
    background: var(--campaign-accent);
    color: #fff8e9;
    font-size: 0.875rem;
}

.sheet-card {
    display: grid;
    gap: 0.75rem;
    align-content: start;
}

.sheet-card-heading {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.55rem 0.75rem;
}

.sheet-card-heading {
    justify-content: space-between;
}

.sheet-facts,
.sheet-list {
    display: grid;
    gap: 0.65rem;
}

.sheet-facts dt {
    font-weight: 700;
}

.sheet-list > li + li {
    padding-top: 0.65rem;
    border-top: 1px solid var(--campaign-border);
}

.sheet-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
}

.sheet-tabs button {
    padding: 0.4rem 0.7rem;
    border: 1px solid var(--campaign-border);
    border-radius: 0.4rem;
}

.sheet-tabs button[data-state='active'] {
    background: var(--campaign-accent);
    color: #fff8e9;
}

@container campaign-places (min-width: 36rem) {
    .sheet-hero-content {
        width: 60%;
    }
}

@container campaign-places (width < 36rem) {
    .sheet-hero-image-actions {
        inset-inline-end: 9%;
        inset-block-start: 21%;
    }

    .sheet-hero-content {
        --place-content-shift: clamp(4px, 2cqi, 12px);
        width: 52%;
        padding-block: 0.5rem;
        padding-inline: calc(
                max(8.5cqi, var(--place-content-inset)) +
                    var(--place-content-shift)
            )
            0;
    }

    .sheet-hero h1 {
        font-size: clamp(0.875rem, 4cqi, 1.5rem);
        line-height: 1.1;
    }

    .sheet-hero-content .chronicles-ornament {
        margin-block: 0.15rem;
        font-size: 0.875rem;
    }

    .sheet-badges {
        gap: 0.15rem;
    }

    .sheet-badges li {
        padding: 0.1rem 0.25rem;
        font-size: 0.625rem;
        line-height: 1.2;
    }
}

@container campaign-places (min-width: 55rem) {
    .sheet-columns {
        grid-template-columns: minmax(0, 4fr) minmax(0, 3fr);
    }
}
</style>
