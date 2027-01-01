<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    Crown,
    Dices,
    Play,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import CampaignArtwork from '@/components/CampaignArtwork.vue';
import { show } from '@/routes/campaigns';

const props = defineProps<{
    campaign: {
        id: number;
        name: string;
        description?: string | null;
        role?: string | null;
        game_type?: string | null;
        theme: string;
        frame?: string | null;
        frame_image: string | null;
        image_url: string;
        members_count: number;
        next_session_at?: string | null;
    };
    sessionLabel?: string;
    listing?: boolean;
}>();

const role = computed(() => {
    switch (props.campaign.role) {
        case 'game_master':
            return 'Maître de jeu';
        case 'player':
            return 'Joueur';
        default:
            return props.campaign.role;
    }
});
</script>

<template>
    <article
        class="illustrated-campaign-card"
        :class="{ 'illustrated-campaign-card--listing': listing }"
    >
        <Link
            :href="show(campaign.id)"
            class="illustrated-campaign-link"
            :aria-label="
                (listing ? 'Ouvrir la campagne ' : 'Reprendre ') + campaign.name
            "
        >
            <div class="illustrated-campaign-panel">
                <CampaignArtwork
                    :campaign-id="campaign.id"
                    :image-url="campaign.image_url"
                    :frame-id="campaign.frame"
                    :frame-image="campaign.frame_image"
                    :theme="campaign.theme"
                    full-frame
                />
                <div
                    class="illustrated-campaign-copy"
                    :class="{
                        'illustrated-campaign-copy--royal':
                            campaign.frame === 'royal',
                    }"
                >
                    <h3 :title="campaign.name">{{ campaign.name }}</h3>
                    <dl v-if="!listing">
                        <div v-if="role">
                            <dt>
                                <Crown aria-hidden="true" /><span
                                    class="sr-only"
                                    >Rôle</span
                                >
                            </dt>
                            <dd>{{ role }}</dd>
                        </div>
                        <div>
                            <dt>
                                <Users aria-hidden="true" /><span
                                    class="sr-only"
                                    >Membres</span
                                >
                            </dt>
                            <dd>{{ campaign.members_count }}</dd>
                        </div>
                        <div
                            v-if="campaign.game_type"
                            class="illustrated-campaign-system"
                        >
                            <dt>
                                <Dices aria-hidden="true" /><span
                                    class="sr-only"
                                    >Système</span
                                >
                            </dt>
                            <dd>{{ campaign.game_type }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
            <span v-if="listing" class="campaign-resume campaign-open">
                Ouvrir la campagne <ArrowRight aria-hidden="true" />
            </span>
            <div v-if="!listing" class="illustrated-campaign-extras">
                <p v-if="campaign.description" class="campaign-description">
                    {{ campaign.description }}
                </p>
                <div class="campaign-card-footer">
                    <p
                        v-if="campaign.next_session_at && sessionLabel"
                        class="campaign-session"
                    >
                        <CalendarDays aria-hidden="true" />
                        <span
                            >Prochaine séance ·
                            <time :datetime="campaign.next_session_at">{{
                                sessionLabel
                            }}</time></span
                        >
                    </p>
                    <span class="campaign-resume"
                        ><Play aria-hidden="true" /> Reprendre</span
                    >
                </div>
            </div>
        </Link>
    </article>
</template>

<style scoped>
.illustrated-campaign-card {
    height: 100%;
}

.illustrated-campaign-card--listing {
    width: min(100%, 38rem);
    margin-inline: auto;
}

.illustrated-campaign-link {
    display: flex;
    height: 100%;
    flex-direction: column;
    border-radius: 0.65rem;
}

.illustrated-campaign-link:hover h3 {
    text-decoration: underline;
    text-underline-offset: 0.15em;
}

.illustrated-campaign-panel {
    position: relative;
    container-type: inline-size;
}

.illustrated-campaign-copy {
    position: absolute;
    z-index: 2;
    inset: 51% 45% 10% 12%;
    display: grid;
    align-content: center;
    gap: 0.5cqi;
    color: #382110;
    overflow-wrap: anywhere;
}

.illustrated-campaign-copy--royal {
    right: 24%;
}

.illustrated-campaign-copy h3 {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    font-size: clamp(0.65rem, 3.75cqi, 1.4rem);
    line-height: 1.05;
}

.illustrated-campaign-card--listing h3 {
    font-size: clamp(0.875rem, 3.75cqi, 1.4rem);
}

.campaign-open {
    align-items: center;
    align-self: center;
    gap: 0.5rem;
    text-align: center;
}

.campaign-open svg {
    width: 1em;
    height: 1em;
    flex-shrink: 0;
}

.illustrated-campaign-copy dl {
    display: flex;
    flex-wrap: wrap;
    gap: 0.3cqi 0.65em;
    font-size: clamp(0.54rem, 2.75cqi, 0.95rem);
    line-height: 1.1;
}

.illustrated-campaign-copy dl div {
    display: flex;
    align-items: flex-start;
    gap: 0.4em;
}

.illustrated-campaign-system {
    flex-basis: 100%;
}

.illustrated-campaign-copy svg,
.illustrated-campaign-extras svg {
    width: 1em;
    height: 1em;
    flex-shrink: 0;
}

.illustrated-campaign-extras {
    display: flex;
    flex: 1;
    flex-direction: column;
    padding: 0.3rem 0.65rem 0.55rem;
}

.campaign-card-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.25rem 0.65rem;
    margin-top: auto;
}

.campaign-session,
.campaign-resume {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}

.campaign-card-footer,
.campaign-description {
    font-size: 0.875rem;
}

.campaign-description {
    display: -webkit-box;
    overflow: hidden;
    margin-block: 0.35rem;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    font-style: italic;
}

.campaign-session {
    border: 1px solid #b78a4c80;
    border-radius: 0.35rem;
    padding: 0.25rem 0.4rem;
}

.campaign-resume {
    justify-content: center;
    margin-inline-start: auto;
    border: 1px solid #b78a4c;
    border-radius: 0.35rem;
    background: #101927;
    color: #fff4dc;
    min-height: 2.75rem;
    padding: 0.3rem 0.65rem;
}

.campaign-resume.campaign-open {
    margin-inline-start: 0;
}

.illustrated-campaign-link:is(:hover, :focus-visible) .campaign-resume {
    background: #29394c;
}

.campaign-resume svg {
    color: #f5ca75;
}
</style>
