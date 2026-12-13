<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, BookOpen, Plus } from '@lucide/vue';
import { computed } from 'vue';
import CampaignDetails from '@/components/CampaignDetails.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { show, store } from '@/routes/campaigns';

const props = defineProps<{
    campaigns: {
        id: number;
        name: string;
        description: string | null;
        role?: string | null;
        game_type: string | null;
        status: 'active' | 'archived';
        members_count: number;
    }[];
    createdCampaignId?: number | null;
}>();

const page = usePage();
const canCreate = computed(() => page.props.auth.capabilities.create_campaign);
const createdCampaign = computed(() =>
    props.campaigns.find((campaign) => campaign.id === props.createdCampaignId),
);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mes campagnes',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Mes campagnes" />

    <main class="chronicles">
        <div class="chronicles-content">
            <header class="chronicles-banner">
                <div class="chronicles-banner-icon">
                    <BookOpen aria-hidden="true" />
                </div>
                <h1>Mes campagnes</h1>
                <p>Retrouvez les aventures auxquelles vous participez.</p>
                <Button v-if="canCreate" as-child class="mt-5">
                    <a href="#create-campaign"
                        ><Plus aria-hidden="true" /> Créer une campagne</a
                    >
                </Button>
            </header>

            <div
                v-if="createdCampaign"
                class="chronicles-card flex flex-wrap items-center justify-between gap-3"
            >
                <p role="status" class="wrap-anywhere">
                    La campagne <strong>{{ createdCampaign.name }}</strong> a
                    été créée.
                </p>
                <Button as-child>
                    <Link :href="show(createdCampaign.id)"
                        >Ouvrir la campagne <ArrowRight aria-hidden="true"
                    /></Link>
                </Button>
            </div>

            <section aria-labelledby="campaign-list" class="space-y-4">
                <h2 id="campaign-list">Campagnes auxquelles je participe</h2>
                <p v-if="!campaigns.length" class="chronicles-empty">
                    {{
                        canCreate
                            ? 'Aucune campagne pour le moment. Créez-en une pour commencer.'
                            : 'Vous ne participez encore à aucune campagne.'
                    }}
                </p>
                <ul v-else class="grid gap-4 lg:grid-cols-2">
                    <li
                        v-for="campaign in campaigns"
                        :key="campaign.id"
                        class="chronicles-card flex min-w-0 flex-col gap-4"
                    >
                        <h3 class="wrap-anywhere">
                            <Link
                                :href="show(campaign.id)"
                                class="hover:underline"
                                >{{ campaign.name }}</Link
                            >
                        </h3>
                        <CampaignDetails
                            :campaign="campaign"
                            :role="campaign.role"
                        />
                        <p
                            v-if="campaign.description"
                            class="line-clamp-3 text-sm wrap-anywhere text-muted-foreground"
                        >
                            {{ campaign.description }}
                        </p>
                        <div
                            class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t pt-4 text-sm"
                        >
                            <span class="text-muted-foreground"
                                >{{ campaign.members_count }}
                                {{
                                    campaign.members_count === 1
                                        ? 'membre'
                                        : 'membres'
                                }}</span
                            >
                            <Link
                                :href="show(campaign.id)"
                                :aria-label="'Ouvrir ' + campaign.name"
                                class="inline-flex items-center gap-2 font-semibold hover:underline"
                            >
                                Ouvrir
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </div>
                    </li>
                </ul>
            </section>

            <section
                v-if="canCreate"
                id="create-campaign"
                class="chronicles-card scroll-mt-4"
                aria-labelledby="create-heading"
            >
                <h2 id="create-heading">Créer une campagne</h2>
                <Form
                    v-bind="store.form()"
                    class="mt-5 grid gap-4"
                    :options="{ preserveScroll: 'errors' }"
                    reset-on-success
                    v-slot="{ errors, processing }"
                >
                    <p
                        v-if="Object.keys(errors).length"
                        role="alert"
                        class="text-sm font-medium text-red-700"
                    >
                        Vérifiez les champs signalés.
                    </p>
                    <div class="grid gap-2">
                        <Label for="campaign-name">Nom (requis)</Label>
                        <Input
                            id="campaign-name"
                            name="name"
                            :aria-invalid="!!errors.name"
                            :aria-describedby="
                                errors.name ? 'campaign-name-error' : undefined
                            "
                            required
                            maxlength="120"
                        />
                        <InputError
                            id="campaign-name-error"
                            :message="errors.name"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="campaign-game-type">Type de jeu</Label>
                        <Input
                            id="campaign-game-type"
                            name="game_type"
                            maxlength="80"
                            placeholder="Ex. fantasy, science-fiction..."
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="campaign-status">Statut</Label>
                        <select
                            id="campaign-status"
                            name="status"
                            required
                            class="h-10 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="active">Active</option>
                            <option value="archived">Archivée</option>
                        </select>
                    </div>
                    <div class="grid gap-2">
                        <Label for="campaign-description"
                            >Description (facultative)</Label
                        >
                        <textarea
                            id="campaign-description"
                            name="description"
                            :aria-invalid="!!errors.description"
                            :aria-describedby="
                                errors.description
                                    ? 'campaign-description-error'
                                    : undefined
                            "
                            rows="3"
                            maxlength="10000"
                            class="chronicles-textarea"
                        />
                        <InputError
                            id="campaign-description-error"
                            :message="errors.description"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label for="campaign-context"
                            >Contexte de la campagne (facultatif)</Label
                        >
                        <textarea
                            id="campaign-context"
                            name="context"
                            :aria-invalid="!!errors.context"
                            :aria-describedby="
                                errors.context
                                    ? 'campaign-context-error'
                                    : undefined
                            "
                            rows="3"
                            maxlength="10000"
                            class="chronicles-textarea"
                        />
                        <InputError
                            id="campaign-context-error"
                            :message="errors.context"
                        />
                    </div>
                    <div>
                        <Button type="submit" :disabled="processing">
                            {{
                                processing
                                    ? 'Création en cours…'
                                    : 'Créer la campagne'
                            }}
                        </Button>
                    </div>
                </Form>
            </section>
        </div>
    </main>
</template>
