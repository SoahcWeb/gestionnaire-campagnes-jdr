<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { BookOpen, CalendarDays, Compass, Feather, Swords } from '@lucide/vue';
import { computed } from 'vue';
import DashboardCampaignCard from '@/components/DashboardCampaignCard.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/campaigns';

defineProps<{
    campaigns: {
        id: number;
        name: string;
        description: string | null;
        role?: string | null;
        game_type: string | null;
        frame: string | null;
        status: 'active' | 'archived';
        members_count: number;
    }[];
}>();

const page = usePage();
const canCreate = computed(() => page.props.auth.capabilities.create_campaign);
</script>

<template>
    <Head title="Votre grimoire de campagne" />

    <div class="chronicles dashboard-grimoire">
        <div
            class="dashboard-parchment"
            style="
                background-image: url('/images/dashboard/parchment-dashboard-bg.png');
            "
        >
            <header class="dashboard-grimoire-heading">
                <Compass class="dashboard-heading-compass" aria-hidden="true" />
                <h1>Votre grimoire de campagne</h1>
                <div class="chronicles-ornament" aria-hidden="true">✦</div>
                <p>
                    Vos mondes, vos héros, leurs aventures... réunis en un seul
                    lieu.
                </p>
            </header>

            <h2
                id="campaign-list"
                class="dashboard-section-heading"
                tabindex="-1"
            >
                <BookOpen aria-hidden="true" /> Campagnes en cours
            </h2>

            <div class="dashboard-overview">
                <section aria-labelledby="campaign-list">
                    <p
                        v-if="!campaigns.length"
                        class="dashboard-campaign-empty"
                    >
                        Vous ne participez encore à aucune campagne.
                    </p>
                    <ul v-else class="dashboard-campaign-grid">
                        <li
                            v-for="campaign in campaigns"
                            :key="campaign.id"
                            class="min-w-0"
                        >
                            <DashboardCampaignCard :campaign="campaign" />
                        </li>
                    </ul>
                </section>

                <aside
                    class="dashboard-adventures"
                    aria-labelledby="adventures-heading"
                >
                    <h2 id="adventures-heading">
                        <Feather aria-hidden="true" /> Vos dernières aventures
                    </h2>
                    <div class="chronicles-ornament" aria-hidden="true">✦</div>
                    <section class="dashboard-adventure-entry">
                        <h3>
                            <CalendarDays aria-hidden="true" /> Prochaine séance
                        </h3>
                        <p>Aucune séance à venir</p>
                    </section>
                    <div class="chronicles-ornament" aria-hidden="true">✦</div>
                    <section class="dashboard-adventure-entry">
                        <h3><Swords aria-hidden="true" /> Dernière quête</h3>
                        <p>Aucune quête récente</p>
                    </section>
                </aside>
            </div>

            <section
                v-if="canCreate"
                id="create-campaign"
                class="chronicles-card mt-6"
                aria-labelledby="create-heading"
            >
                <h2 id="create-heading">Créer une campagne</h2>
                <Form
                    v-bind="store.form()"
                    class="mt-5 grid max-w-xl gap-4"
                    :options="{ preserveScroll: 'errors' }"
                    reset-on-success
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="campaign-name">Nom (requis)</Label>
                        <Input
                            id="campaign-name"
                            name="name"
                            :aria-invalid="!!errors.name"
                            required
                            maxlength="120"
                        />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="campaign-game-type">Type de jeu</Label>
                        <Input
                            id="campaign-game-type"
                            name="game_type"
                            maxlength="80"
                            placeholder="Ex. fantasy, science-fiction..."
                        />
                        <InputError :message="errors.game_type" />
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
                        <InputError :message="errors.status" />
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
                            rows="3"
                            maxlength="10000"
                            class="chronicles-textarea"
                            :aria-invalid="!!errors.description"
                        />
                        <InputError :message="errors.description" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="campaign-context"
                            >Contexte (facultatif)</Label
                        >
                        <textarea
                            id="campaign-context"
                            name="context"
                            rows="3"
                            maxlength="10000"
                            class="chronicles-textarea"
                            :aria-invalid="!!errors.context"
                        />
                        <InputError :message="errors.context" />
                    </div>
                    <Button type="submit" :disabled="processing">
                        {{
                            processing
                                ? 'Création en cours…'
                                : 'Créer la campagne'
                        }}
                    </Button>
                </Form>
            </section>
        </div>
    </div>
</template>
