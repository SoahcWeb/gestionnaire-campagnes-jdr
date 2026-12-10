<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import CampaignDetails from '@/components/CampaignDetails.vue';
import CampaignNoteForm from '@/components/CampaignNoteForm.vue';
import CampaignQuests from '@/components/CampaignQuests.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, update } from '@/routes/campaigns';

import {
    destroy as removeMember,
    store as inviteMember,
} from '@/routes/campaigns/members';

const props = defineProps<{
    campaign: {
        id: number;
        name: string;
        description: string | null;
        context: string | null;
        game_type?: string | null;
        status?: string | null;
        quests: {
            id: number;
            title: string;
            summary: string | null;
            status: 'proposed' | 'saved';
            save_url?: string;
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
            role: 'game_master' | 'player';
        }[];
    };
    contentActions: {
        createPlace: string | null;
        createNote: string | null;
        createQuest: string | null;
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

defineOptions({
    layout: { breadcrumbs: [{ title: 'Campagnes', href: index() }] },
});
</script>

<template>
    <Head :title="campaign.name" />

    <div class="chronicles chronicles-workspace" :key="campaign.id">
        <div class="chronicles-content">
            <header class="chronicles-banner">
                <Link
                    :href="index()"
                    class="mb-5 inline-flex items-center gap-2 text-sm font-medium hover:underline"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" /> Mes
                    campagnes
                </Link>
                <h1 class="wrap-anywhere">{{ campaign.name }}</h1>
                <p
                    v-if="campaign.description"
                    class="wrap-anywhere whitespace-pre-wrap"
                >
                    {{ campaign.description }}
                </p>
                <CampaignDetails :campaign="campaign" :role="role" />
            </header>

            <section class="chronicles-card">
                <h2 class="text-xl font-semibold">Contexte</h2>
                <p
                    class="mt-2 wrap-anywhere whitespace-pre-wrap text-muted-foreground"
                >
                    {{ campaign.context || 'Aucun contexte renseigné.' }}
                </p>
            </section>

            <section class="grid scroll-mt-4 gap-4" aria-labelledby="joueurs">
                <h2 id="joueurs" tabindex="-1">Joueurs</h2>
                <section v-if="permissions.invite" class="chronicles-card">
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

                <section class="chronicles-card">
                    <h2 class="text-xl font-semibold">
                        Participants ({{ campaign.members.length }})
                    </h2>
                    <p
                        v-if="!campaign.members.length"
                        class="chronicles-empty mt-4"
                    >
                        Aucun membre.
                    </p>
                    <ul v-else class="mt-4 divide-y">
                        <li
                            v-for="member in campaign.members"
                            :key="member.id"
                            class="flex flex-wrap items-center justify-between gap-3 py-4"
                        >
                            <div>
                                <p class="font-medium">{{ member.name }}</p>
                                <p
                                    class="text-sm wrap-anywhere text-muted-foreground"
                                >
                                    {{ member.email }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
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
                                <Form
                                    v-if="
                                        permissions.remove &&
                                        member.role === 'player'
                                    "
                                    v-bind="
                                        removeMember.form({
                                            campaign: campaign.id,
                                            member: member.id,
                                        })
                                    "
                                    v-slot="{ processing }"
                                >
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        size="sm"
                                        :disabled="processing"
                                    >
                                        Retirer
                                    </Button>
                                </Form>
                            </div>
                        </li>
                    </ul>
                </section>
            </section>

            <section
                class="chronicles-card scroll-mt-4"
                aria-labelledby="lieux"
            >
                <h2 id="lieux" tabindex="-1">Lieux</h2>
                <p v-if="!campaign.places.length" class="chronicles-empty mt-4">
                    Aucun lieu enregistré.
                </p>
                <ul v-else class="mt-4 divide-y">
                    <li
                        v-for="place in campaign.places"
                        :key="place.id"
                        class="py-3 wrap-anywhere"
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
                :key="campaign.id"
                :quests="campaign.quests"
                :create-url="contentActions.createQuest"
            />

            <section
                class="chronicles-card"
                aria-labelledby="campaign-notes-heading"
            >
                <h2 id="campaign-notes-heading">Notes entre les séances</h2>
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
                            <h3 v-if="note.update_url">Partie publique</h3>
                            <p class="whitespace-pre-wrap">
                                {{ note.public_text }}
                            </p>
                        </div>
                        <div
                            v-if="note.update_url && note.private_text"
                            class="chronicles-notice mt-2"
                        >
                            <h3>Partie privée</h3>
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

            <section v-if="permissions.edit" class="chronicles-card">
                <h2 class="text-xl font-semibold">Modifier la campagne</h2>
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
                    <div>
                        <Button type="submit" :disabled="processing">
                            Enregistrer
                        </Button>
                    </div>
                </Form>
            </section>
        </div>
    </div>
</template>
