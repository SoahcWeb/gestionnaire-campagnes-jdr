<script setup lang="ts">
import AiProvenance from '@/components/AiProvenance.vue';
import { Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    Compass,
    Crown,
    Eye,
    FileText,
    LoaderCircle,
    LockKeyhole,
    MapPin,
    Sparkles,
    Swords,
    Upload,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import CampaignImageGenerator from '@/components/CampaignImageGenerator.vue';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import CampaignDetailBanner from '@/components/CampaignDetailBanner.vue';
import CampaignDetails from '@/components/CampaignDetails.vue';
import CampaignPlaceImage from '@/components/CampaignPlaceImage.vue';
import CampaignQuestStrip from '@/components/CampaignQuestStrip.vue';
import CampaignSessionTimeline from '@/components/CampaignSessionTimeline.vue';
import IllustratedLink from '@/components/IllustratedLink.vue';
import { campaignEntryUrl } from '@/lib/campaignNavigation';
import { storeNote } from '@/actions/App/Http/Controllers/CampaignContentController';
import { calendar } from '@/routes';
import { index as members } from '@/routes/campaigns/members';
import { index as notes } from '@/routes/campaigns/notes';
import { index as places } from '@/routes/campaigns/places';
import { index as quests } from '@/routes/campaigns/quests';
import type {
    CampaignQuestPreview,
    CampaignSettings,
    CampaignTimelineSession,
} from '@/types/campaign';

const props = defineProps<{
    campaign: {
        id: number;
        name: string;
        description: string | null;
        game_type?: string | null;
        image_url: string;
        ai_generated?: boolean;
        ai_image_generated?: boolean;
        places: {
            id: number;
            name: string;
            description: string | null;
            image_url?: string;
        }[];
        quests: CampaignQuestPreview[];
        session_timeline: CampaignTimelineSession[];
        next_session_id: number | null;
        notes: {
            id: number;
            public_text: string | null;
            private_text?: string | null;
        }[];
        members: { role: string }[];
    };
    role?: string;
    artwork?: string;
    mapArtwork?: string;
    mapUrl?: string | null;
    mapMode?: CampaignSettings['map_mode'] | null;
    panelFrame?: string;
    defaultQuestImage: string;
    defaultPlaceImage: string;
    canEdit: boolean;
    canCreateQuest: boolean;
    canCreatePlace: boolean;
    canInvite: boolean;
    deleteUrl: string | null;
}>();

defineEmits<{ edit: [] }>();
const imageGenerator = ref<InstanceType<typeof CampaignImageGenerator>>();
const imageInput = ref<HTMLInputElement>();
const uploadingImage = ref(false);

function useCampaignImage(image: File) {
    if (uploadingImage.value) return;
    uploadingImage.value = true;
    router.post(
        `/campaigns/${props.campaign.id}/banner-image`,
        { _method: 'PUT', image_file: image },
        {
            preserveScroll: true,
            onSuccess: () => {
                imageGenerator.value?.close();
                toast.success('Image de campagne enregistrée.');
            },
            onError: (errors) =>
                toast.error(
                    errors.image_file ??
                        'Impossible d’enregistrer l’image de campagne.',
                ),
            onHttpException: () => {
                toast.error('Impossible d’enregistrer l’image de campagne.');
                return false;
            },
            onNetworkError: () => {
                toast.error('Impossible d’enregistrer l’image de campagne.');
                return false;
            },
            onFinish: () => {
                uploadingImage.value = false;
            },
        },
    );
}

const playerCount = computed(
    () => props.campaign.members.filter(({ role }) => role === 'player').length,
);
const mapStyle = computed(() => {
    if (props.mapUrl) {
        return {
            borderImageSource: props.panelFrame,
            borderImageSlice: '180',
            backgroundImage: `url(${props.mapUrl})`,
            backgroundPosition: 'center',
            backgroundSize: 'contain',
            backgroundClip: 'padding-box',
        };
    }

    if (props.mapMode) {
        return {
            borderImageSource: props.panelFrame,
            backgroundImage: 'none',
        };
    }

    return props.mapArtwork
        ? {
              borderImageSource:
                  'url(/images/campaigns/maps/campaign-map-' +
                  props.mapArtwork +
                  '.png)',
              backgroundImage: 'none',
          }
        : { backgroundImage: 'url(/images/dashboard/parchment-map-bg.png)' };
});
const noteGroups = computed(() => [
    {
        title: 'Visible aux joueurs',
        icon: Eye,
        tone: 'shared',
        entries: props.campaign.notes
            .filter((note) => note.public_text)
            .map((note) => ({ id: note.id, text: note.public_text })),
        empty: 'Aucune note partagée.',
    },
    ...(props.canEdit
        ? [
              {
                  title: 'Privé du maître de jeu',
                  icon: LockKeyhole,
                  tone: 'private',
                  entries: props.campaign.notes
                      .filter((note) => note.private_text)
                      .map((note) => ({
                          id: note.id,
                          text: note.private_text,
                      })),
                  empty: 'Aucune note privée.',
              },
          ]
        : []),
]);

const placeUrl = (id: number) =>
    campaignEntryUrl('places', props.campaign.id, id);

function deleteCampaign() {
    if (props.deleteUrl) {
        router.delete(props.deleteUrl, {
            onBefore: () =>
                window.confirm(
                    `Supprimer définitivement la campagne « ${props.campaign.name} » ?`,
                ),
        });
    }
}
</script>

<template>
    <div class="campaign-overview-heading">
        <CampaignDetailBanner
            class="campaign-overview-banner"
            :artwork="artwork"
            :image="campaign.image_url"
            wide
        >
            <template #image-actions v-if="canEdit">
                <div
                    class="sheet-hero-image-actions"
                    role="group"
                    aria-label="Image de la campagne"
                >
                    <input
                        ref="imageInput"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        hidden
                        @change="
                            (event) => {
                                const input =
                                    event.currentTarget as HTMLInputElement;
                                const image = input.files?.[0];
                                input.value = '';
                                if (image) useCampaignImage(image);
                            }
                        "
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
                                    :disabled="uploadingImage"
                                    @click="imageGenerator?.open()"
                                >
                                    <Sparkles aria-hidden="true" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Générer une image</TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
            </template>
            <div class="campaign-identity">
                <div class="campaign-identity-title">
                    <img
                        v-if="artwork"
                        :src="`/images/campaigns/themes/emblem-${artwork}.png`"
                        class="campaign-identity-emblem"
                        alt=""
                        width="1536"
                        height="1024"
                    />
                    <Crown
                        v-else
                        class="campaign-identity-fallback size-8"
                        aria-hidden="true"
                    />
                    <h1>{{ campaign.name }}</h1>
                    <AiProvenance
                        :text="campaign.ai_generated"
                        :image="campaign.ai_image_generated"
                    />
                </div>
                <div class="chronicles-ornament my-2" aria-hidden="true">✦</div>
                <CampaignDetails
                    :campaign="campaign"
                    :role="role"
                    :player-count="playerCount"
                />
            </div>
        </CampaignDetailBanner>
        <CampaignImageGenerator
            v-if="canEdit"
            ref="imageGenerator"
            kind="campaign"
            :campaign-id="campaign.id"
            :disabled="uploadingImage"
            controlled
            saved
            @use="useCampaignImage"
        />
        <div
            v-if="
                canInvite ||
                canCreateQuest ||
                canCreatePlace ||
                canEdit ||
                deleteUrl
            "
            class="campaign-overview-actions"
            role="group"
            aria-label="Actions de campagne"
        >
            <IllustratedLink
                v-if="canInvite"
                :href="members.url(campaign.id) + '#invite-email'"
                image="/images/campaigns/buttons/add-player.png"
            >
                Ajouter un joueur
            </IllustratedLink>
            <IllustratedLink
                v-if="canCreatePlace"
                :href="places.url(campaign.id) + '#campaign-place-editor'"
                image="/images/campaigns/buttons/create-place.png"
            >
                Créer un lieu
            </IllustratedLink>
            <IllustratedLink
                v-if="canCreateQuest"
                :href="quests.url(campaign.id) + '#quest-form-new'"
                image="/images/campaigns/buttons/create-quest.png"
            >
                Créer une quête
            </IllustratedLink>
            <IllustratedLink
                v-if="canEdit"
                image="/images/campaigns/buttons/edit-campaign.png"
                aria-controls="campaign-edit"
                @click="$emit('edit')"
            >
                Modifier la campagne
            </IllustratedLink>
            <IllustratedLink
                v-if="deleteUrl"
                class="campaign-action--danger"
                image="/images/campaigns/buttons/delete-campaign.png"
                @click="deleteCampaign"
            >
                Supprimer la campagne
            </IllustratedLink>
        </div>
    </div>

    <CampaignSessionTimeline
        :key="campaign.id"
        :sessions="campaign.session_timeline"
        :next-session-id="campaign.next_session_id"
        :note-action="canEdit ? storeNote.url(campaign.id) : undefined"
        :panel-frame="panelFrame"
        :create-url="
            canEdit
                ? calendar.url({ query: { create: 1, campaign: campaign.id } })
                : undefined
        "
    />

    <p
        v-if="campaign.description"
        class="chronicles-card campaign-panel whitespace-pre-wrap"
        :style="{ borderImageSource: panelFrame }"
    >
        {{ campaign.description }}
    </p>

    <div class="campaign-overview-panels">
        <section
            class="campaign-panel chronicles-card"
            :style="{ borderImageSource: panelFrame }"
            aria-labelledby="active-quests"
        >
            <div class="campaign-panel-heading">
                <h2 id="active-quests">
                    <Swords aria-hidden="true" /> Quêtes en cours
                </h2>
                <Link :href="quests(campaign.id)" class="campaign-panel-action"
                    >Ouvrir les quêtes</Link
                >
            </div>
            <p v-if="!campaign.quests.length" class="campaign-empty">
                Aucune quête enregistrée.
            </p>
            <CampaignQuestStrip
                v-else
                :campaign-id="campaign.id"
                :quests="campaign.quests"
                :default-image="defaultQuestImage"
            />
        </section>

        <section
            class="campaign-panel chronicles-card"
            :style="{ borderImageSource: panelFrame }"
            aria-labelledby="session-notes"
        >
            <h2 id="session-notes">
                <FileText aria-hidden="true" /> Notes de séance
            </h2>
            <div
                v-for="group in noteGroups"
                :key="group.title"
                class="campaign-note-group"
            >
                <h3 class="campaign-badge" :data-tone="group.tone">
                    <component
                        :is="group.icon"
                        class="size-4 shrink-0"
                        aria-hidden="true"
                    />
                    {{ group.title }}
                </h3>
                <p v-if="!group.entries.length" class="campaign-empty">
                    {{ group.empty }}
                </p>
                <ul v-else class="divide-y divide-border">
                    <li
                        v-for="entry in group.entries.slice(0, 3)"
                        :key="entry.id"
                        class="py-2"
                    >
                        <p class="line-clamp-3 whitespace-pre-wrap">
                            {{ entry.text }}
                        </p>
                    </li>
                </ul>
            </div>
            <Link :href="notes(campaign.id)" class="campaign-panel-action"
                >Ouvrir les notes de séance</Link
            >
        </section>
    </div>

    <div class="campaign-atlas">
        <section
            class="campaign-map chronicles-card"
            :class="{
                'campaign-map--themed': (mapArtwork || panelFrame) && !mapUrl,
            }"
            :style="mapStyle"
            aria-labelledby="campaign-map-title"
        >
            <header class="campaign-map-heading">
                <h2 id="campaign-map-title">Carte de la campagne</h2>
                <p
                    v-if="campaign.places.length && (mapUrl || !mapMode)"
                    class="text-sm"
                >
                    Fond illustratif
                </p>
            </header>
            <div v-if="campaign.places.length" class="campaign-map-legend">
                <h3>Lieux répertoriés</h3>
                <ul class="mt-2 flex flex-wrap gap-2">
                    <li
                        v-for="place in campaign.places"
                        :key="place.id"
                        class="min-w-0"
                    >
                        <Link
                            :href="placeUrl(place.id)"
                            class="campaign-map-link"
                        >
                            <MapPin
                                class="size-4 shrink-0"
                                aria-hidden="true"
                            />
                            <span>{{ place.name }}</span>
                        </Link>
                    </li>
                </ul>
            </div>
            <div v-else class="campaign-map-empty">
                <Compass class="mx-auto mb-2 size-8" aria-hidden="true" />
                <p>Les lieux enregistrés apparaîtront ici.</p>
            </div>
        </section>

        <section
            class="campaign-panel chronicles-card"
            :style="{ borderImageSource: panelFrame }"
            aria-labelledby="discovered-places"
        >
            <h2 id="discovered-places">
                <MapPin aria-hidden="true" /> Lieux découverts
            </h2>
            <p v-if="!campaign.places.length" class="campaign-empty">
                Aucun lieu enregistré.
            </p>
            <ul v-else class="divide-y divide-border">
                <li v-for="place in campaign.places" :key="place.id">
                    <Link
                        :href="placeUrl(place.id)"
                        class="campaign-panel-link"
                    >
                        <div class="w-24 shrink-0">
                            <CampaignPlaceImage
                                :src="place.image_url || defaultPlaceImage"
                                alt=""
                                class="rounded"
                            />
                        </div>
                        <span class="min-w-0 flex-1">
                            <span class="campaign-row-title">{{
                                place.name
                            }}</span>
                            <span
                                v-if="place.description"
                                class="line-clamp-3 text-sm whitespace-pre-wrap"
                                >{{ place.description }}</span
                            >
                            <span class="campaign-panel-action"
                                >Voir le lieu</span
                            >
                        </span>
                        <ChevronRight
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>
            <Link
                v-if="canEdit"
                :href="places(campaign.id)"
                class="campaign-panel-action"
            >
                Ajouter un lieu
            </Link>
        </section>
    </div>
</template>

<style scoped>
.campaign-identity {
    /* Keep the centered content on the parchment, before the art at 47%. */
    width: min(100%, 35cqi);
    text-align: center;
}

.campaign-identity .chronicles-ornament {
    margin-inline: auto;
}

.campaign-identity-title {
    --campaign-emblem-width: clamp(1.75rem, 10cqi, 6rem);
    --campaign-title-clearance: clamp(1rem, 5.5cqi, 3rem);
    --campaign-title-gap: clamp(0.25rem, 0.6cqi, 0.5rem);
    position: relative;
    display: grid;
    align-items: center;
    min-height: calc(var(--campaign-emblem-width) * 2 / 3);
    min-width: 0;
    padding-inline: var(--campaign-title-clearance);
}

.campaign-identity-title:has(.campaign-identity-fallback) {
    min-height: 2rem;
}

.campaign-identity-title h1 {
    min-width: 0;
    font-size: clamp(1rem, 3.8cqi, 3.5rem);
    line-height: 1.1;
}

.campaign-identity-emblem,
.campaign-identity-fallback {
    position: absolute;
    inset-block: 0;
    inset-inline-end: calc(
        100% - var(--campaign-title-clearance) + var(--campaign-title-gap)
    );
    margin-block: auto;
}

.campaign-identity-emblem {
    width: var(--campaign-emblem-width);
    height: auto;
}

.chronicles-details {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.25rem clamp(0.25rem, 0.65cqi, 0.5rem);
    align-items: start;
}

.chronicles-details > :deep(div) {
    display: grid;
    grid-column: span 2;
    grid-row: span 2;
    grid-template-rows: subgrid;
    min-width: 0;
}

.chronicles-details > :deep(div:nth-child(3):last-child) {
    grid-column: 2 / span 2;
}

.chronicles-details :deep(dt) {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.2rem;
    color: inherit;
    font-size: clamp(0.625rem, 1.1cqi, 0.75rem);
    line-height: 1.15;
}

.chronicles-details :deep(svg) {
    flex: none;
    width: 0.85em;
    height: 0.85em;
}

.chronicles-details :deep(dd) {
    font-size: clamp(0.75rem, 1.8cqi, 1rem);
    line-height: 1.15;
}

@container place-hero (min-width: 40rem) {
    .chronicles-details {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .chronicles-details > :deep(div),
    .chronicles-details > :deep(div:nth-child(3):last-child) {
        grid-column: span 1;
    }

    .chronicles-details :deep(dt) {
        white-space: nowrap;
    }
}
</style>
