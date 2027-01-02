<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { CircleCheck, MapPin, ScrollText } from '@lucide/vue';
import { computed, ref } from 'vue';
import CampaignNoteForm from '@/components/CampaignNoteForm.vue';
import CampaignOverview from '@/components/CampaignOverview.vue';
import CampaignPlaces from '@/components/CampaignPlaces.vue';
import CampaignQuests from '@/components/CampaignQuests.vue';
import CampaignSectionPanorama from '@/components/CampaignSectionPanorama.vue';
import CampaignSettingsFields from '@/components/CampaignSettingsFields.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/composables/useInitials';
import {
    campaignEntryUrl,
    campaignSections,
    type CampaignSection,
} from '@/lib/campaignNavigation';
import type { CampaignEntry } from '@/lib/campaignNavigation';
import {
    campaignListBackgroundUrl,
    placeCountLabels,
    placeCountPlaqueUrl,
    placeDefaultImageUrl,
    placePanoramaUrl,
    placesBackgroundUrl,
} from '@/lib/campaignPlaces';
import type {
    CampaignPlace,
    PlaceGenerationContext,
    PlaceGenerationPricing,
    PlaceNote,
    PlaceSession,
} from '@/lib/campaignPlaces';
import { update } from '@/routes/campaigns';
import type {
    CampaignSettings,
    CampaignTimelineSession,
    QuestDetails,
    QuestImageSettings,
} from '@/types/campaign';

import {
    destroy as removeMember,
    store as inviteMember,
} from '@/routes/campaigns/members';

const props = defineProps<{
    section: CampaignSection;
    sectionItem: CampaignEntry | null;
    theme: string;
    defaultQuestImage: string;
    placeGenerationContext?: PlaceGenerationContext | null;
    placeGenerationPricing?: PlaceGenerationPricing | null;
    questGenerationPricing?: PlaceGenerationPricing | null;
    campaign: {
        id: number;
        name: string;
        description: string | null;
        context: string | null;
        game_type?: string | null;
        settings?: CampaignSettings | null;
        map_mode?: CampaignSettings['map_mode'] | null;
        map_url?: string | null;
        image_url: string;
        ai_generated?: boolean;
        ai_image_generated?: boolean;
        characters: { id: number; name: string; description?: string | null }[];
        status?: string | null;
        quests: {
            ai_generated?: boolean;
            ai_image_generated?: boolean;
            id: number;
            title: string;
            summary: string | null;
            status: 'proposed' | 'saved';
            save_url?: string;
            image_update_url?: string;
            details?: QuestDetails | null;
            image_settings?: QuestImageSettings | null;
            image_url?: string | null;
        }[];
        places: CampaignPlace[];
        notes: PlaceNote[];
        game_sessions: PlaceSession[];
        session_timeline: CampaignTimelineSession[];
        next_session_id: number | null;
        members: {
            id: number;
            name: string;
            email: string;
            avatar: string | null;
            avatar_preference: 'female' | 'male' | null;
            role: 'game_master' | 'player';
        }[];
    };
    contentActions: {
        createPlace: string | null;
        createNote: string | null;
        createQuest: string | null;
        generatePlace: string | null;
        generateQuest: string | null;
        deleteCampaign: string | null;
    };
    permissions: {
        edit: boolean;
        invite: boolean;
        remove: boolean;
    };
}>();

const page = usePage();
const role = computed(
    () =>
        props.campaign.members.find(
            (member) => member.id === page.props.auth.user.id,
        )?.role,
);
const campaignEditor = ref<HTMLDetailsElement>();

function openCampaignEditor() {
    const editor = campaignEditor.value;
    if (!editor) return;

    editor.open = true;
    editor.scrollIntoView({ block: 'start' });
    editor.querySelector<HTMLInputElement>('input[name="name"]')?.focus({
        preventScroll: true,
    });
}

const removingMember = ref(false);
const { getInitials } = useInitials();

function confirmMemberRemoval(member: (typeof props.campaign.members)[number]) {
    router.delete(
        removeMember.url({ campaign: props.campaign.id, member: member.id }),
        {
            preserveScroll: true,
            onBefore: () =>
                window.confirm(`Retirer « ${member.name} » de la campagne ?`),
            onStart: () => (removingMember.value = true),
            onFinish: () => (removingMember.value = false),
        },
    );
}

const artworkNames: Record<string, string> = {
    dnd: 'dnd5e',
    cthulhu: 'cthulhu',
    vampire: 'vampire',
    starwars: 'starwars',
};
const defaultPlayerAvatar = computed(() => {
    const artwork = artworkNames[props.theme];

    return artwork
        ? `/images/campaigns/avatars/default-player-${artwork}.${artwork === 'starwars' ? 'webp' : 'png'}`
        : undefined;
});

function memberAvatar(member: (typeof props.campaign.members)[number]) {
    if (member.avatar) return member.avatar;

    return member.role === 'player' ? (defaultPlayerAvatar.value ?? '') : '';
}

const panelFrames: Record<string, string> = {
    dnd: 'url(/images/campaigns/cards/campaign-card-dnd5e.png)',
    cthulhu: 'url(/images/campaigns/cards/campaign-card-cthulhu.webp)',
    vampire: 'url(/images/campaigns/cards/campaign-card-vampire.webp)',
    starwars: 'url(/images/campaigns/cards/campaign-card-starwars.webp)',
};
const panelFrame = computed(() => panelFrames[props.theme]);

const backgroundArtwork = computed(() => artworkNames[props.theme]);
const pageBackground = computed(() => {
    const page = {
        overview: 'overview',
        members: 'players',
        places: undefined,
        quests: undefined,
        notes: 'notes',
    }[props.section];

    if (!page) return;

    const artwork = backgroundArtwork.value ?? 'dnd5e';

    return `/images/campaigns/page-backgrounds/${page}-background-${artwork}.webp`;
});
const defaultPlaceImage = computed(() =>
    placeDefaultImageUrl(backgroundArtwork.value),
);
const sectionSubtitle = computed(() => {
    if (props.section === 'notes') {
        return 'Retrouvez et partagez les notes de vos séances.';
    }

    if (props.section === 'members') {
        return 'Retrouvez les participants de votre campagne.';
    }
});
const sectionBanner = computed(() =>
    placePanoramaUrl(
        backgroundArtwork.value ??
            (sectionSubtitle.value ? 'dnd5e' : undefined),
    ),
);
const sectionPlaque = computed(() =>
    placeCountPlaqueUrl(backgroundArtwork.value),
);
const isPlacesOrQuests = computed(
    () =>
        props.section === 'places' ||
        (props.section === 'quests' && !props.sectionItem),
);
const sectionCounts = computed(() => {
    if (props.section === 'quests') {
        const { length: total } = props.campaign.quests;
        const published = props.campaign.quests.filter(
            ({ status }) => status === 'saved',
        ).length;

        return [
            {
                label: `${total} ${total > 1 ? 'quêtes' : 'quête'}`,
                icon: ScrollText,
            },
            {
                label: `${published} ${published > 1 ? 'publiées' : 'publiée'}`,
                icon: CircleCheck,
            },
        ];
    }

    const { total, visited } = placeCountLabels(props.campaign.places);

    return [
        { label: total, icon: MapPin },
        { label: visited, icon: CircleCheck },
    ];
});
const campaignBackground = computed(() =>
    props.section === 'places'
        ? placesBackgroundUrl(props.theme)
        : backgroundArtwork.value
          ? `/images/campaigns/themes/campaign-bg-${backgroundArtwork.value}.png`
          : '/images/dashboard/parchment-dashboard-bg.png',
);
const listBackground = computed(() =>
    props.sectionItem
        ? undefined
        : campaignListBackgroundUrl(props.section, backgroundArtwork.value),
);
</script>

<template>
    <Head
        :title="
            (sectionItem?.name ?? campaignSections[section].title) +
            ' · ' +
            campaign.name
        "
    />

    <div
        class="chronicles chronicles-workspace campaign-workspace"
        :class="{
            'dashboard-parchment': !pageBackground,
            'campaign-overview': section === 'overview',
            'campaign-workspace--illustrated-page': pageBackground,
            'campaign-workspace--section-panorama': sectionSubtitle,
            'campaign-workspace--themed':
                !pageBackground && !isPlacesOrQuests && backgroundArtwork,
            'campaign-workspace--entries': isPlacesOrQuests,
            'campaign-workspace--illustrated-list': listBackground,
            'campaign-workspace--place-detail':
                section === 'places' && sectionItem,
        }"
        :data-campaign-theme="theme"
        :key="campaign.id"
        :style="
            pageBackground
                ? undefined
                : {
                      backgroundImage: `var(--campaign-workspace-background, url(${campaignBackground}))`,
                  }
        "
    >
        <div
            v-if="pageBackground"
            class="campaign-page-backdrop"
            :style="{ backgroundImage: `url(${pageBackground})` }"
            aria-hidden="true"
        />
        <div
            v-if="listBackground"
            class="campaign-list-backdrop"
            aria-hidden="true"
        >
            <div
                class="campaign-list-backdrop-image"
                :style="{ backgroundImage: `url(${listBackground})` }"
            />
        </div>
        <div
            :key="`${section}-${sectionItem?.id ?? 'index'}`"
            class="chronicles-content"
            :class="{ 'campaign-entries-content': isPlacesOrQuests }"
            :scroll-region="pageBackground ? '' : undefined"
            :tabindex="pageBackground ? 0 : undefined"
            :role="pageBackground ? 'region' : undefined"
            :aria-label="
                pageBackground ? campaignSections[section].title : undefined
            "
        >
            <CampaignOverview
                v-if="section === 'overview'"
                :campaign="campaign"
                :artwork="
                    backgroundArtwork ??
                    (!campaign.game_type?.trim() ? 'dnd5e' : undefined)
                "
                :role="role"
                :map-artwork="backgroundArtwork"
                :map-url="campaign.map_url"
                :map-mode="campaign.map_mode"
                :default-quest-image="defaultQuestImage"
                :default-place-image="defaultPlaceImage"
                :panel-frame="panelFrame"
                :can-edit="permissions.edit"
                :can-create-quest="!!contentActions.createQuest"
                :can-create-place="!!contentActions.createPlace"
                :can-invite="permissions.invite"
                :delete-url="contentActions.deleteCampaign"
                @edit="openCampaignEditor"
            />
            <CampaignSectionPanorama
                v-else-if="
                    (isPlacesOrQuests || sectionSubtitle) &&
                    !sectionItem &&
                    sectionBanner
                "
                :title="campaignSections[section].title"
                :subtitle="sectionSubtitle"
                :image="sectionBanner"
                :plaque="isPlacesOrQuests ? sectionPlaque : undefined"
                :counts="isPlacesOrQuests ? sectionCounts : undefined"
            />
            <header
                v-else-if="
                    !sectionItem ||
                    (section !== 'places' && section !== 'quests')
                "
                class="campaign-section-heading"
            >
                <h1>
                    {{
                        section === 'places'
                            ? campaignSections.places.title
                            : (sectionItem?.name ??
                              campaignSections[section].title)
                    }}
                </h1>
                <div
                    class="chronicles-ornament my-3 max-w-xs"
                    aria-hidden="true"
                >
                    ✦
                </div>
            </header>

            <section
                v-if="section === 'overview' && campaign.context"
                class="chronicles-card"
                :style="{ borderImageSource: panelFrame }"
            >
                <h2 class="text-xl font-semibold">Contexte</h2>
                <p
                    class="mt-2 wrap-anywhere whitespace-pre-wrap text-muted-foreground"
                >
                    {{ campaign.context }}
                </p>
            </section>

            <section
                v-if="section === 'members'"
                class="grid gap-4"
                aria-label="Gestion des joueurs"
            >
                <section
                    class="chronicles-card"
                    :style="{ borderImageSource: panelFrame }"
                >
                    <h2 class="text-xl font-semibold">
                        Participants ({{ campaign.members.length }})
                    </h2>
                    <p
                        v-if="!campaign.members.length"
                        class="chronicles-empty mt-4"
                    >
                        Aucun membre.
                    </p>
                    <ul v-else class="campaign-member-grid mt-4 grid gap-3">
                        <li
                            v-for="member in campaign.members"
                            :key="member.id"
                            class="grid min-w-0 content-start justify-items-center gap-2 rounded-lg border p-4 text-center"
                        >
                            <Avatar class="size-20">
                                <AvatarImage
                                    v-if="memberAvatar(member)"
                                    :src="memberAvatar(member)"
                                    alt=""
                                    class="object-cover"
                                />
                                <AvatarFallback>
                                    <span v-if="member.role === 'player'">
                                        {{ getInitials(member.name) }}
                                    </span>
                                    <img
                                        v-else
                                        :src="
                                            member.avatar_preference ===
                                            'female'
                                                ? '/images/campaigns/avatars/default-gamemaster-female.png'
                                                : '/images/campaigns/avatars/default-gamemaster-male.png'
                                        "
                                        alt=""
                                        class="size-full object-cover"
                                    />
                                </AvatarFallback>
                            </Avatar>
                            <p class="font-medium wrap-anywhere">
                                {{ member.name }}
                            </p>
                            <p
                                class="text-sm wrap-anywhere text-muted-foreground"
                            >
                                {{ member.email }}
                            </p>
                            <span
                                class="rounded-full bg-muted px-3 py-1 text-sm"
                            >
                                {{
                                    member.role === 'game_master'
                                        ? 'Maître de jeu'
                                        : member.role === 'player'
                                          ? 'Joueur'
                                          : member.role
                                }}
                            </span>
                            <Button
                                v-if="
                                    permissions.remove &&
                                    member.role === 'player'
                                "
                                type="button"
                                variant="destructive"
                                size="sm"
                                :aria-label="`Retirer ${member.name}`"
                                :disabled="removingMember"
                                @click="confirmMemberRemoval(member)"
                            >
                                Retirer
                            </Button>
                        </li>
                    </ul>
                </section>

                <section
                    v-if="permissions.invite"
                    class="chronicles-card"
                    :style="{ borderImageSource: panelFrame }"
                >
                    <h2 class="text-xl font-semibold">Inviter un joueur</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Le joueur doit déjà avoir un compte sur l’application.
                    </p>
                    <Form
                        v-bind="inviteMember.form(campaign.id)"
                        class="mt-5 flex max-w-xl flex-col gap-4 sm:flex-row sm:items-start"
                        :options="{ preserveScroll: true }"
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid flex-1 gap-2">
                            <Label for="invite-email">Adresse e-mail</Label>
                            <Input
                                id="invite-email"
                                type="email"
                                name="email"
                                :aria-invalid="!!errors.email"
                                :aria-describedby="
                                    errors.email
                                        ? 'invite-email-error'
                                        : undefined
                                "
                                required
                                autocomplete="email"
                            />
                            <InputError
                                id="invite-email-error"
                                :message="errors.email"
                            />
                        </div>
                        <Button
                            type="submit"
                            class="sm:mt-6"
                            :disabled="processing"
                            >Inviter</Button
                        >
                    </Form>
                </section>
            </section>

            <CampaignPlaces
                v-if="section === 'places'"
                :key="campaign.id"
                :place-id="sectionItem?.id"
                :campaign-id="campaign.id"
                :places="campaign.places"
                :characters="campaign.characters"
                :quests="campaign.quests"
                :notes="campaign.notes"
                :sessions="campaign.game_sessions"
                :create-url="contentActions.createPlace"
                :generate-url="contentActions.generatePlace"
                :panel-frame="panelFrame"
                :default-image="defaultPlaceImage"
                :artwork="backgroundArtwork"
                :generation-context="placeGenerationContext"
                :generation-pricing="placeGenerationPricing"
            />

            <CampaignQuests
                v-if="section === 'quests'"
                :quest-id="sectionItem?.id"
                :key="campaign.id"
                :campaign-id="campaign.id"
                :artwork="backgroundArtwork"
                :quests="campaign.quests"
                :create-url="contentActions.createQuest"
                :generation-pricing="questGenerationPricing"
                :generate-url="contentActions.generateQuest"
                :default-image="defaultQuestImage"
                :places="campaign.places"
                :characters="campaign.characters"
                :panel-frame="panelFrame"
            />

            <section
                v-if="section === 'notes'"
                class="chronicles-card"
                :style="{ borderImageSource: panelFrame }"
                aria-label="Notes de la campagne"
            >
                <p v-if="!campaign.notes.length" class="chronicles-empty mt-4">
                    Aucune note disponible.
                </p>
                <ul v-else class="mt-4 divide-y">
                    <li
                        v-for="note in campaign.notes"
                        :id="`note-${note.id}`"
                        :key="note.id"
                        class="scroll-mt-4 py-4 wrap-anywhere"
                    >
                        <p
                            v-if="
                                note.campaign_place_id || note.game_session_id
                            "
                            class="mb-2 text-sm"
                        >
                            <Link
                                v-if="note.campaign_place_id"
                                :href="
                                    campaignEntryUrl(
                                        'places',
                                        campaign.id,
                                        note.campaign_place_id,
                                    )
                                "
                                class="underline"
                                >Voir le lieu associé</Link
                            >
                            <span v-if="note.game_session_id" class="ml-2"
                                >Séance du
                                {{
                                    campaign.game_sessions
                                        .find(
                                            ({ id }) =>
                                                id === note.game_session_id,
                                        )
                                        ?.played_at.slice(0, 10)
                                }}</span
                            >
                        </p>
                        <div v-if="note.public_text">
                            <h3>Visible aux joueurs</h3>
                            <p class="whitespace-pre-wrap">
                                {{ note.public_text }}
                            </p>
                        </div>
                        <div
                            v-if="note.update_url && note.private_text"
                            class="chronicles-notice mt-2"
                            :style="{ borderImageSource: panelFrame }"
                        >
                            <h3>Privé du maître de jeu</h3>
                            <p class="whitespace-pre-wrap">
                                {{ note.private_text }}
                            </p>
                        </div>
                        <details v-if="note.update_url" class="mt-3">
                            <summary class="mb-3 cursor-pointer">
                                Modifier la note
                            </summary>
                            <CampaignNoteForm
                                :action="note.update_url"
                                :note="note"
                            />
                        </details>
                    </li>
                </ul>
                <div
                    v-if="contentActions.createNote"
                    class="mt-5 border-t pt-4"
                >
                    <CampaignNoteForm :action="contentActions.createNote" />
                </div>
            </section>

            <details
                v-if="section === 'overview' && permissions.edit"
                id="campaign-edit"
                ref="campaignEditor"
                class="chronicles-card scroll-mt-4"
                :style="{ borderImageSource: panelFrame }"
            >
                <summary class="cursor-pointer font-semibold">
                    Modifier la campagne
                </summary>
                <Form
                    v-bind="update.form(campaign.id)"
                    class="mt-5 grid max-w-xl gap-4"
                    :options="{ preserveScroll: true }"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="edit-campaign-name">Nom</Label>
                        <Input
                            id="edit-campaign-name"
                            name="name"
                            :aria-invalid="!!errors.name"
                            :aria-describedby="
                                errors.name
                                    ? 'edit-campaign-name-error'
                                    : undefined
                            "
                            :default-value="campaign.name"
                            required
                            maxlength="120"
                        />
                        <InputError
                            id="edit-campaign-name-error"
                            :message="errors.name"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-campaign-description"
                            >Description</Label
                        >
                        <textarea
                            id="edit-campaign-description"
                            name="description"
                            :aria-invalid="!!errors.description"
                            :aria-describedby="
                                errors.description
                                    ? 'edit-campaign-description-error'
                                    : undefined
                            "
                            rows="4"
                            maxlength="10000"
                            class="chronicles-textarea"
                            :value="campaign.description ?? ''"
                        />
                        <InputError
                            id="edit-campaign-description-error"
                            :message="errors.description"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-campaign-context"
                            >Contexte de la campagne</Label
                        >
                        <textarea
                            id="edit-campaign-context"
                            name="context"
                            :aria-invalid="!!errors.context"
                            :aria-describedby="
                                errors.context
                                    ? 'edit-campaign-context-error'
                                    : undefined
                            "
                            rows="4"
                            maxlength="10000"
                            class="chronicles-textarea"
                            :value="campaign.context ?? ''"
                        />
                        <InputError
                            id="edit-campaign-context-error"
                            :message="errors.context"
                        />
                    </div>
                    <CampaignSettingsFields
                        :campaign-id="campaign.id"
                        :key="campaign.map_url ?? 'no-map'"
                        id-prefix="edit-campaign"
                        :game-type="campaign.game_type"
                        :settings="campaign.settings"
                        :map-url="campaign.map_url"
                        :errors="errors"
                    />
                    <div>
                        <Button type="submit" :disabled="processing">
                            Enregistrer
                        </Button>
                    </div>
                </Form>
            </details>
        </div>
    </div>
</template>
