<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    ChevronRight,
    Compass,
    Crown,
    Eye,
    FileText,
    Flag,
    LockKeyhole,
    MapPin,
    Swords,
} from '@lucide/vue';
import { computed } from 'vue';
import CampaignDetails from '@/components/CampaignDetails.vue';
import { index as members } from '@/routes/campaigns/members';
import { index as notes } from '@/routes/campaigns/notes';
import { index as places } from '@/routes/campaigns/places';
import { index as quests } from '@/routes/campaigns/quests';
import type { CampaignSettings } from '@/types/campaign';

const props = defineProps<{
    campaign: {
        id: number;
        name: string;
        description: string | null;
        game_type?: string | null;
        places: { id: number; name: string; description: string | null }[];
        quests: {
            id: number;
            title: string;
            summary: string | null;
            status: 'proposed' | 'saved';
        }[];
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
    canEdit: boolean;
    canCreateQuest: boolean;
    canInvite: boolean;
    deleteUrl: string | null;
}>();

const playerCount = computed(
    () => props.campaign.members.filter(({ role }) => role === 'player').length,
);
const activeQuests = computed(() =>
    props.campaign.quests.filter(({ status }) => status === 'saved'),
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

const placeUrl = (id: number) => places.url(props.campaign.id) + '#lieu-' + id;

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
        <header
            class="campaign-section-heading campaign-identity"
            :class="{ 'campaign-identity--illustrated': artwork }"
            :data-identity-artwork="artwork"
        >
            <span
                v-if="artwork"
                class="campaign-identity-frame"
                :style="{
                    borderImageSource:
                        'url(/images/campaigns/themes/campaign-card-' +
                        artwork +
                        '.png)',
                }"
                aria-hidden="true"
            />
            <div class="campaign-identity-content">
                <div class="campaign-identity-title">
                    <img
                        v-if="artwork"
                        :src="
                            '/images/campaigns/themes/emblem-' +
                            artwork +
                            '.png'
                        "
                        class="campaign-identity-emblem"
                        alt=""
                        width="1536"
                        height="1024"
                    />
                    <Crown
                        v-else
                        class="campaign-heading-icon size-10 shrink-0"
                        aria-hidden="true"
                    />
                    <h1>{{ campaign.name }}</h1>
                </div>
                <div class="chronicles-ornament" aria-hidden="true">✦</div>
                <CampaignDetails
                    :campaign="campaign"
                    :role="role"
                    :player-count="playerCount"
                />
                <p
                    v-if="campaign.description"
                    class="max-w-prose whitespace-pre-wrap"
                >
                    {{ campaign.description }}
                </p>
            </div>
        </header>
        <div
            v-if="canCreateQuest || canInvite || deleteUrl"
            class="campaign-overview-actions"
            role="group"
            aria-label="Actions de campagne"
        >
            <Link
                v-if="canInvite"
                :href="members.url(campaign.id) + '#invite-email'"
            >
                <img
                    src="/images/campaigns/buttons/add-player.png"
                    alt="Ajouter un joueur"
                    width="2172"
                    height="724"
                />
            </Link>
            <Link
                v-if="canCreateQuest"
                :href="quests.url(campaign.id) + '#quest-title-new'"
            >
                <img
                    src="/images/campaigns/buttons/create-quest.png"
                    alt="Créer une quête"
                    width="2172"
                    height="724"
                />
            </Link>
            <button v-if="deleteUrl" type="button" @click="deleteCampaign">
                <img
                    src="/images/campaigns/buttons/delete-campaign.png"
                    alt="Supprimer la campagne"
                    width="2172"
                    height="724"
                />
            </button>
        </div>
    </div>

    <div class="campaign-overview-panels">
        <section
            class="campaign-panel chronicles-card"
            :style="{ borderImageSource: panelFrame }"
            aria-labelledby="active-quests"
        >
            <h2 id="active-quests">
                <Swords aria-hidden="true" /> Quêtes en cours
            </h2>
            <p v-if="!activeQuests.length" class="campaign-empty">
                Aucune quête enregistrée.
            </p>
            <ul v-else class="divide-y divide-border">
                <li
                    v-for="quest in activeQuests"
                    :key="quest.id"
                    class="flex items-start gap-3 py-3"
                >
                    <Flag class="campaign-row-icon" aria-hidden="true" />
                    <div class="min-w-0 flex-1">
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1"
                        >
                            <h3>{{ quest.title }}</h3>
                            <span class="campaign-badge" data-tone="shared"
                                >Enregistrée</span
                            >
                        </div>
                        <p
                            v-if="quest.summary"
                            class="mt-1 line-clamp-3 text-sm whitespace-pre-wrap"
                        >
                            {{ quest.summary }}
                        </p>
                    </div>
                </li>
            </ul>
            <Link :href="quests(campaign.id)" class="campaign-panel-action"
                >Ouvrir les quêtes</Link
            >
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
                        <MapPin class="campaign-row-icon" aria-hidden="true" />
                        <span class="min-w-0 flex-1">
                            <span class="campaign-row-title">{{
                                place.name
                            }}</span>
                            <span
                                v-if="place.description"
                                class="line-clamp-3 text-sm whitespace-pre-wrap"
                                >{{ place.description }}</span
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
