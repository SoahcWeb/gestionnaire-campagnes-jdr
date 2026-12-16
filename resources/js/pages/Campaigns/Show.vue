<script setup lang="ts">
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CampaignNoteForm from '@/components/CampaignNoteForm.vue';
import CampaignOverview from '@/components/CampaignOverview.vue';
import CampaignQuests from '@/components/CampaignQuests.vue';
import CampaignSettingsFields from '@/components/CampaignSettingsFields.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/composables/useInitials';
import {
    campaignSections,
    type CampaignSection,
} from '@/lib/campaignNavigation';
import { update } from '@/routes/campaigns';
import type { CampaignSettings, QuestDetails } from '@/types/campaign';

import {
    destroy as removeMember,
    store as inviteMember,
} from '@/routes/campaigns/members';

const props = defineProps<{
    section: CampaignSection;
    theme: string;
    campaign: {
        id: number;
        name: string;
        description: string | null;
        context: string | null;
        game_type?: string | null;
        settings?: CampaignSettings | null;
        map_mode?: CampaignSettings['map_mode'] | null;
        map_url?: string | null;
        characters: { id: number; name: string }[];
        status: 'active' | 'archived';
        questDraft: {
            title: string;
            summary: string;
            status: 'proposed';
        } | null;
        quests: {
            id: number;
            title: string;
            summary: string | null;
            status: 'proposed' | 'saved';
            save_url?: string;
            update_url?: string;
            details?: QuestDetails | null;
        }[];
        places: { id: number; name: string; description: string | null }[];
        notes: {
            id: number;
            public_text: string | null;
            private_text?: string | null;
            update_url?: string;
        }[];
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
        deleteCampaign: string | null;
    };
    permissions: {
        edit: boolean;
        invite: boolean;
        remove: boolean;
        generate_quest: boolean;
        quest_generation_enabled: boolean;
    };
}>();

const page = usePage();
const role = computed(
    () =>
        props.campaign.members.find(
            (member) => member.id === page.props.auth.user.id,
        )?.role,
);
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
};
const defaultPlayerAvatar = computed(() => {
    const artwork = artworkNames[props.theme];

    return artwork
        ? '/images/campaigns/avatars/default-player-' + artwork + '.png'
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
};
const panelFrame = computed(() => panelFrames[props.theme]);

const backgroundArtwork = computed(() => artworkNames[props.theme]);
const campaignBackground = computed(() =>
    backgroundArtwork.value
        ? '/images/campaigns/themes/campaign-bg-' +
          backgroundArtwork.value +
          '.png'
        : '/images/dashboard/parchment-dashboard-bg.png',
);
</script>

<template>
    <Head :title="campaignSections[section].title + ' · ' + campaign.name" />

    <div
        class="chronicles chronicles-workspace campaign-workspace dashboard-parchment"
        :class="{
            'campaign-overview': section === 'overview',
            'campaign-workspace--themed': backgroundArtwork,
        }"
        :data-campaign-theme="theme"
        :key="campaign.id"
        :style="{ backgroundImage: 'url(' + campaignBackground + ')' }"
    >
        <div class="chronicles-content" :key="section">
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
                :panel-frame="panelFrame"
                :can-edit="permissions.edit"
                :can-create-quest="!!contentActions.createQuest"
                :can-invite="permissions.invite"
                :delete-url="contentActions.deleteCampaign"
            />
            <header v-else class="campaign-section-heading">
                <h1>{{ campaignSections[section].title }}</h1>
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
                    <ul
                        v-else
                        class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
                    >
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

            <section
                v-if="section === 'places'"
                class="chronicles-card scroll-mt-4"
                :style="{ borderImageSource: panelFrame }"
                aria-label="Lieux de la campagne"
            >
                <p v-if="!campaign.places.length" class="chronicles-empty mt-4">
                    Aucun lieu enregistré.
                </p>
                <ul v-else class="mt-4 divide-y">
                    <li
                        v-for="place in campaign.places"
                        :key="place.id"
                        :id="'lieu-' + place.id"
                        tabindex="-1"
                        class="campaign-place py-3 wrap-anywhere"
                    >
                        <h3>{{ place.name }}</h3>
                        <p
                            v-if="place.description"
                            class="whitespace-pre-wrap text-muted-foreground"
                        >
                            {{ place.description }}
                        </p>
                    </li>
                </ul>
                <Form
                    v-if="contentActions.createPlace"
                    :action="contentActions.createPlace"
                    method="post"
                    error-bag="place"
                    :options="{ preserveScroll: true }"
                    reset-on-success
                    class="mt-5 grid gap-3 border-t pt-4"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="place-name">Nom du lieu</Label>
                        <Input
                            id="place-name"
                            name="name"
                            required
                            maxlength="120"
                            :aria-invalid="!!errors.name"
                        />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="place-description">Description</Label>
                        <textarea
                            id="place-description"
                            name="description"
                            rows="3"
                            maxlength="10000"
                            class="chronicles-textarea"
                            :aria-invalid="!!errors.description"
                        />
                        <InputError :message="errors.description" />
                    </div>
                    <div>
                        <Button type="submit" :disabled="processing"
                            >Ajouter le lieu</Button
                        >
                    </div>
                </Form>
            </section>

            <CampaignQuests
                v-if="section === 'quests'"
                :key="campaign.id"
                :campaign-id="campaign.id"
                :quests="campaign.quests"
                :create-url="contentActions.createQuest"
                :places="campaign.places"
                :characters="campaign.characters"
                :game-type="campaign.game_type"
                :can-generate="permissions.generate_quest"
                :can-update="permissions.edit"
                :generation-enabled="permissions.quest_generation_enabled"
                :quest-draft="campaign.questDraft"
                :style="{ borderImageSource: panelFrame }"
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
                        :key="note.id"
                        class="py-4 wrap-anywhere"
                    >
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
                class="chronicles-card"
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
                        <Label for="edit-campaign-game-type">Type de jeu</Label>
                        <Input
                            id="edit-campaign-game-type"
                            name="game_type"
                            maxlength="80"
                            :default-value="campaign.game_type ?? ''"
                        />
                        <InputError
                            id="edit-campaign-game-type-error"
                            :message="errors.game_type"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-campaign-status">Statut</Label>
                        <select
                            id="edit-campaign-status"
                            name="status"
                            required
                            class="h-10 rounded-md border bg-background px-3 text-sm"
                            :value="campaign.status"
                        >
                            <option value="active">Active</option>
                            <option value="archived">Archivée</option>
                        </select>
                        <InputError
                            id="edit-campaign-status-error"
                            :message="errors.status"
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
