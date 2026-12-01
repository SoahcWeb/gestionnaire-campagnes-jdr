<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

defineProps<{
    campaign: {
        id: number;
        name: string;
        description: string | null;
        context: string | null;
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
    };
}>();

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

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-8 p-6">
        <Link
            href="/dashboard"
            class="text-sm text-muted-foreground hover:underline"
        >
            ← Retour aux campagnes
        </Link>

        <header>
            <h1 class="text-3xl font-semibold">{{ campaign.name }}</h1>
            <p class="mt-2 whitespace-pre-wrap text-muted-foreground">
                {{ campaign.description || 'Aucune description.' }}
            </p>
        </header>

        <section class="rounded-xl border p-6">
            <h2 class="text-xl font-semibold">Contexte</h2>
            <p class="mt-2 whitespace-pre-wrap text-muted-foreground">
                {{ campaign.context || 'Aucun contexte renseigné.' }}
            </p>
        </section>

        <section v-if="permissions.edit" class="rounded-xl border p-6">
            <h2 class="text-xl font-semibold">Modifier la campagne</h2>
            <Form
                :action="`/campaigns/${campaign.id}`"
                method="put"
                class="mt-5 grid max-w-xl gap-4"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="edit-campaign-name">Nom</Label>
                    <Input
                        id="edit-campaign-name"
                        name="name"
                        :default-value="campaign.name"
                        required
                        maxlength="120"
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="edit-campaign-description">Description</Label>
                    <textarea
                        id="edit-campaign-description"
                        name="description"
                        rows="4"
                        maxlength="10000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        :value="campaign.description ?? ''"
                    />
                    <InputError :message="errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="edit-campaign-context"
                        >Contexte de la campagne</Label
                    >
                    <textarea
                        id="edit-campaign-context"
                        name="context"
                        rows="4"
                        maxlength="10000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        :value="campaign.context ?? ''"
                    />
                    <InputError :message="errors.context" />
                </div>
                <div>
                    <Button type="submit" :disabled="processing">
                        Enregistrer
                    </Button>
                </div>
            </Form>
        </section>

        <section v-if="permissions.invite" class="rounded-xl border p-6">
            <h2 class="text-xl font-semibold">Inviter un joueur</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Le joueur doit déjà avoir un compte sur l’application.
            </p>
            <Form
                :action="`/campaigns/${campaign.id}/members`"
                method="post"
                class="mt-5 flex max-w-xl flex-col gap-4 sm:flex-row sm:items-end"
                v-slot="{ errors, processing }"
            >
                <div class="grid flex-1 gap-2">
                    <Label for="invite-email">Adresse e-mail</Label>
                    <Input
                        id="invite-email"
                        type="email"
                        name="email"
                        required
                        placeholder="joueur@example.com"
                    />
                    <InputError :message="errors.email" />
                </div>
                <Button type="submit" :disabled="processing"> Inviter </Button>
            </Form>
        </section>

        <section class="rounded-xl border p-6">
            <h2 class="text-xl font-semibold">
                Membres ({{ campaign.members.length }})
            </h2>
            <ul class="mt-4 divide-y">
                <li
                    v-for="member in campaign.members"
                    :key="member.id"
                    class="flex flex-wrap items-center justify-between gap-3 py-4"
                >
                    <div>
                        <p class="font-medium">{{ member.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ member.email }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-full bg-muted px-3 py-1 text-sm">
                            {{
                                member.role === 'game_master'
                                    ? 'Maître de jeu'
                                    : 'Joueur'
                            }}
                        </span>
                        <Form
                            v-if="
                                permissions.remove && member.role === 'player'
                            "
                            :action="`/campaigns/${campaign.id}/members/${member.id}`"
                            method="delete"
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

        <section
            v-if="permissions.generate_quest"
            class="rounded-xl border p-6"
        >
            <h2 class="text-xl font-semibold">Générer une quête</h2>
            <p class="mt-2 text-sm text-muted-foreground">
                La génération de quêtes n’est pas encore disponible.
            </p>
            <Button class="mt-4" disabled> Générer une quête </Button>
        </section>
    </main>
</template>
