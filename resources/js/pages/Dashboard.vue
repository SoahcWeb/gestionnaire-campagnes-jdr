<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

defineProps<{
    campaigns: {
        id: number;
        name: string;
        description: string | null;
        role: 'game_master' | 'player';
        members_count: number;
    }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Mes campagnes" />

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-8 p-6">
        <header>
            <h1 class="text-3xl font-semibold">Mes campagnes</h1>
            <p class="mt-2 text-muted-foreground">
                Créez une campagne ou retrouvez celles dont vous êtes membre.
            </p>
        </header>

        <section id="create-campaign" class="rounded-xl border p-6">
            <h2 class="text-xl font-semibold">Créer une campagne</h2>
            <Form
                action="/campaigns"
                method="post"
                class="mt-5 grid max-w-xl gap-4"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="campaign-name">Nom</Label>
                    <Input
                        id="campaign-name"
                        name="name"
                        required
                        maxlength="120"
                        placeholder="Les brumes de Valombre"
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="campaign-description">Description</Label>
                    <textarea
                        id="campaign-description"
                        name="description"
                        rows="3"
                        maxlength="10000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        placeholder="Le point de départ de votre aventure..."
                    />
                    <InputError :message="errors.description" />
                </div>
                <div class="grid gap-2">
                    <Label for="campaign-context"
                        >Contexte de la campagne</Label
                    >
                    <textarea
                        id="campaign-context"
                        name="context"
                        rows="3"
                        maxlength="10000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        placeholder="Univers, enjeux et éléments importants..."
                    />
                    <InputError :message="errors.context" />
                </div>
                <div>
                    <Button type="submit" :disabled="processing">
                        Créer la campagne
                    </Button>
                </div>
            </Form>
        </section>

        <section class="space-y-4">
            <h2 class="text-xl font-semibold">
                Campagnes auxquelles je participe
            </h2>
            <p
                v-if="campaigns.length === 0"
                class="rounded-xl border border-dashed p-6 text-muted-foreground"
            >
                Aucune campagne pour le moment. Créez-en une pour commencer.
            </p>
            <ul v-else class="grid gap-4 md:grid-cols-2">
                <li
                    v-for="campaign in campaigns"
                    :key="campaign.id"
                    class="rounded-xl border p-5"
                >
                    <Link
                        :href="`/campaigns/${campaign.id}`"
                        class="text-lg font-semibold hover:underline"
                    >
                        {{ campaign.name }}
                    </Link>
                    <p class="mt-2 line-clamp-3 text-sm text-muted-foreground">
                        {{ campaign.description || 'Aucune description.' }}
                    </p>
                    <div class="mt-4 flex items-center justify-between text-sm">
                        <span class="rounded-full bg-muted px-3 py-1">
                            {{
                                campaign.role === 'game_master'
                                    ? 'Maître de jeu'
                                    : 'Joueur'
                            }}
                        </span>
                        <span class="text-muted-foreground">
                            {{ campaign.members_count }}
                            {{
                                campaign.members_count === 1
                                    ? 'membre'
                                    : 'membres'
                            }}
                        </span>
                    </div>
                </li>
            </ul>
        </section>
    </main>
</template>
