<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BookOpen, CalendarDays, Compass, Feather, Swords } from '@lucide/vue';
import DashboardCampaignCard from '@/components/DashboardCampaignCard.vue';
import WorkspaceBackground from '@/components/WorkspaceBackground.vue';

defineProps<{
    campaigns: {
        id: number;
        name: string;
        description: string | null;
        role?: string | null;
        game_type?: string | null;
        theme: string;
        frame?: string | null;
        members_count: number;
    }[];
}>();
</script>

<template>
    <Head title="Votre grimoire de campagne" />

    <div class="chronicles dashboard-grimoire illustrated-workspace">
        <WorkspaceBackground image="/images/dashboard/accueil-background.png" />
        <div class="dashboard-parchment">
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
        </div>
    </div>
</template>
