<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { MapPin, ScrollText } from '@lucide/vue';
import CampaignBannerLinks from '@/components/CampaignBannerLinks.vue';
import ChroniclesTab from '@/components/ChroniclesTab.vue';
import DashboardCampaignCard from '@/components/DashboardCampaignCard.vue';
import PageBanner from '@/components/PageBanner.vue';
import WorkspaceBackground from '@/components/WorkspaceBackground.vue';

defineProps<{
    campaigns: InstanceType<
        typeof DashboardCampaignCard
    >['$props']['campaign'][];
    activeQuestCount: number;
    nextSession: { at: string; campaign: string } | null;
    activity: {
        id: string;
        kind: 'quest' | 'place';
        label: string;
        campaign: string;
        summary: string;
        at: string;
    }[];
}>();

const dateFormatter = new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function formatDate(value: string) {
    return dateFormatter.format(new Date(value));
}
</script>

<template>
    <Head title="Bienvenue dans Chroniques" />

    <div class="chronicles dashboard-grimoire illustrated-workspace">
        <WorkspaceBackground image="/images/dashboard/accueil-background.png" />
        <div class="dashboard-parchment">
            <PageBanner
                class="dashboard-banner"
                title="Bienvenue dans Chroniques"
                subtitle="Préparez vos sessions, retrouvez vos compagnons et donnez vie à vos aventures"
            >
                <template #actions>
                    <CampaignBannerLinks aria-label="Raccourcis de l’accueil" />
                </template>
            </PageBanner>

            <div class="dashboard-indicators">
                <div class="dashboard-indicator">
                    <img
                        src="/images/dashboard/cards/carte-campagnes.png"
                        width="2172"
                        height="724"
                        class="indicator-art"
                        alt=""
                        aria-hidden="true"
                    />
                    <dl class="indicator-content">
                        <dt>Campagnes</dt>
                        <dd class="indicator-number">{{ campaigns.length }}</dd>
                        <dd class="indicator-caption">
                            Campagnes créées et suivies
                        </dd>
                    </dl>
                </div>
                <div class="dashboard-indicator">
                    <img
                        src="/images/dashboard/cards/carte-prochaine-seance.png"
                        width="2172"
                        height="724"
                        class="indicator-art"
                        alt=""
                        aria-hidden="true"
                    />
                    <dl class="indicator-content">
                        <dt>Prochaine séance</dt>
                        <template v-if="nextSession">
                            <dd>
                                <time :datetime="nextSession.at">{{
                                    formatDate(nextSession.at)
                                }}</time>
                            </dd>
                            <dd
                                class="indicator-caption indicator-campaign-name"
                                :title="nextSession.campaign"
                            >
                                {{ nextSession.campaign }}
                            </dd>
                        </template>
                        <dd v-else class="indicator-caption">
                            Aucune séance à venir
                        </dd>
                    </dl>
                </div>
                <div class="dashboard-indicator">
                    <img
                        src="/images/dashboard/cards/carte-quetes.png"
                        width="2172"
                        height="724"
                        class="indicator-art"
                        alt=""
                        aria-hidden="true"
                    />
                    <dl class="indicator-content">
                        <dt>Quêtes actives</dt>
                        <dd class="indicator-number">{{ activeQuestCount }}</dd>
                        <dd class="indicator-caption">
                            Dans toutes vos campagnes
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="dashboard-columns">
                <section
                    aria-labelledby="campaign-list"
                    class="dashboard-campaigns min-w-0"
                >
                    <ChroniclesTab
                        id="campaign-list"
                        class="dashboard-section-tab"
                        tabindex="-1"
                    >
                        Reprendre une campagne
                    </ChroniclesTab>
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
                            <DashboardCampaignCard
                                :campaign="campaign"
                                :session-label="
                                    campaign.next_session_at
                                        ? formatDate(campaign.next_session_at)
                                        : undefined
                                "
                            />
                        </li>
                    </ul>
                </section>

                <section aria-labelledby="activity-heading" class="min-w-0">
                    <ChroniclesTab
                        id="activity-heading"
                        class="dashboard-section-tab"
                    >
                        Activité récente
                    </ChroniclesTab>
                    <div class="dashboard-activity">
                        <p v-if="!activity.length">
                            Aucune activité récente dans vos campagnes.
                        </p>
                        <ul v-else>
                            <li v-for="event in activity" :key="event.id">
                                <component
                                    :is="
                                        event.kind === 'quest'
                                            ? ScrollText
                                            : MapPin
                                    "
                                    class="activity-icon"
                                    aria-hidden="true"
                                />
                                <div class="min-w-0">
                                    <strong>{{ event.label }}</strong>
                                    <p>
                                        {{ event.campaign }} ·
                                        {{ event.summary }}
                                    </p>
                                    <time :datetime="event.at">{{
                                        formatDate(event.at)
                                    }}</time>
                                </div>
                            </li>
                        </ul>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>

<style scoped>
.dashboard-parchment {
    --dashboard-section-gap: 16px;
    container-type: inline-size;
    display: grid;
    row-gap: var(--dashboard-section-gap);
    background: #f5e5c4ba;
}

@media (min-width: 768px) {
    .dashboard-parchment {
        --dashboard-section-gap: 24px;
    }
}

.dashboard-banner {
    --dashboard-banner-visible-gap: 17px;
    /* Two one-pixel workspace borders are above the banner. */
    --page-banner-start-padding: calc(
        var(--dashboard-banner-visible-gap) - 2px
    );
    /* The lowest ornament leaves 92 transparent pixels in a 2172px image. */
    --page-banner-end-trim: -4.23cqi;
    margin-block-end: 0;
}

.dashboard-indicators,
.dashboard-columns {
    display: grid;
    gap: clamp(0.65rem, 1.6vw, 1.25rem);
}

.dashboard-indicators {
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 17.5rem), 1fr));
    row-gap: var(--dashboard-section-gap);
}

.dashboard-campaigns {
    container-type: inline-size;
}

.dashboard-campaign-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 20px;
}

@container (min-width: 30rem) {
    .dashboard-campaign-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

.dashboard-activity {
    border: 1px solid #b78a4c;
    border-radius: 0.65rem;
    background: linear-gradient(130deg, #fff4dc, #f1dfba);
    box-shadow: inset 0 0 0 2px #c89d6533;
    overflow-wrap: anywhere;
}

.dashboard-indicator {
    position: relative;
    isolation: isolate;
    container-type: inline-size;
    display: grid;
    align-content: center;
    min-width: 0;
    aspect-ratio: 2172 / 724;
    /* Use the outermost painted edges of the three illustrations. */
    margin-block: -6.9% -7.55%;
}

.indicator-art {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: contain;
    pointer-events: none;
}

.indicator-content {
    position: relative;
    z-index: 1;
    min-width: 0;
    margin-inline: 20% 32%;
    color: #2d1c12;
    font-size: clamp(0.75rem, 4.2cqi, 1rem);
    line-height: 1.15;
}

.dashboard-indicator dt {
    font-weight: 700;
}

.dashboard-section-tab {
    margin-inline: 0 auto;
    /* The visible frame ends roughly 0.6px above the tab box. */
    margin-block-end: 15.4px;
}

.dashboard-indicator .indicator-number {
    font-size: clamp(1rem, 6cqi, 1.55rem);
    font-weight: 700;
    line-height: 1.1;
}

.dashboard-indicator .indicator-caption {
    margin-top: 0.15rem;
    color: #624833;
    font-size: clamp(0.625rem, 3.5cqi, 0.875rem);
    font-style: italic;
}

.indicator-campaign-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.dashboard-activity {
    padding: 0.65rem 0.9rem;
}

.dashboard-activity li {
    display: flex;
    align-items: start;
    gap: 0.65rem;
    padding-block: 0.55rem;
}

.dashboard-activity li + li {
    border-top: 1px solid #b78a4c60;
}

.dashboard-activity li p,
.dashboard-activity time {
    font-size: 0.875rem;
}

.dashboard-activity time {
    color: #624833;
}

.activity-icon {
    flex-shrink: 0;
    border: 1px solid #b78a4c;
    border-radius: 25%;
    width: 2rem;
    height: 2rem;
    padding: 0.35rem;
    background: #f2d89e;
    color: #30200f;
}

@container (min-width: 47rem) {
    .dashboard-columns {
        grid-template-columns: minmax(0, 1fr) clamp(14rem, 28cqi, 23rem);
    }
}
</style>
