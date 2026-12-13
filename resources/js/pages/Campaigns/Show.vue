<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import CampaignDetails from '@/components/CampaignDetails.vue';
import CampaignQuests from '@/components/CampaignQuests.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { update } from '@/routes/campaigns';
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
        game_type: string | null;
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
        }[];
        members: {
            id: number;
            name: string;
            email: string;
            role: 'game_master' | 'player';
        }[];
    };
    permissions: {
        edit: boolean;
        invite: boolean;
        remove: boolean;
        generate_quest: boolean;
        quest_generation_enabled: boolean;
        quest_generation_fake: boolean;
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
    layout: {
        breadcrumbs: [
            {
                title: 'Mes campagnes',
                href: dashboard(),
            },
            {
                title: 'Campagne',
                href: '#',
            },
        ],
    },
});
</script>

<template>
    <Head :title="campaign.name" />

    <main class="chronicles">
        <div class="chronicles-content">
            <header class="chronicles-banner">
                <Link
                    :href="dashboard()"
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

            <CampaignQuests
                :key="campaign.id"
                :campaign-id="campaign.id"
                :quests="campaign.quests"
                :can-generate="permissions.generate_quest"
                :can-update="permissions.edit"
                :generation-enabled="permissions.quest_generation_enabled"
                :generation-fake="permissions.quest_generation_fake"
                :quest-draft="campaign.questDraft"
            />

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
                    <div>
                        <Button type="submit" :disabled="processing">
                            Enregistrer
                        </Button>
                    </div>
                </Form>
            </section>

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
                                errors.email ? 'invite-email-error' : undefined
                            "
                            required
                            autocomplete="email"
                        />
                        <InputError
                            id="invite-email-error"
                            :message="errors.email"
                        />
                    </div>
                    <Button type="submit" class="sm:mt-6" :disabled="processing"
                        >Inviter</Button
                    >
                </Form>
            </section>

            <section class="chronicles-card">
                <h2 class="text-xl font-semibold">
                    Membres ({{ campaign.members.length }})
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
        </div>
    </main>
</template>
