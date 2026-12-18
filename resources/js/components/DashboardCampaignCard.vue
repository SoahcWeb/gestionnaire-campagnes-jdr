<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Crown, Dices, Users } from '@lucide/vue';
import { computed } from 'vue';
import CampaignArtwork from '@/components/CampaignArtwork.vue';
import { show } from '@/routes/campaigns';

const props = defineProps<{
    campaign: {
        id: number;
        name: string;
        role?: string | null;
        game_type?: string | null;
        theme: string;
        frame?: string | null;
        members_count: number;
    };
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
    <Link
        :href="show(campaign.id)"
        :aria-label="campaign.name"
        :title="campaign.name"
        class="campaign-folder"
        :data-campaign-theme="campaign.theme"
    >
        <CampaignArtwork
            :campaign-id="campaign.id"
            :frame-id="campaign.frame"
            :theme="campaign.theme"
        />
        <div class="campaign-folder-copy">
            <h3>{{ campaign.name }}</h3>
            <dl>
                <div v-if="role">
                    <dt><Crown aria-hidden="true" /> Rôle</dt>
                    <dd>{{ role }}</dd>
                </div>
                <div v-if="campaign.game_type">
                    <dt><Dices aria-hidden="true" /> Système</dt>
                    <dd>{{ campaign.game_type }}</dd>
                </div>
                <div>
                    <dt><Users aria-hidden="true" /> Membres</dt>
                    <dd>{{ campaign.members_count }}</dd>
                </div>
            </dl>
        </div>
    </Link>
</template>

<style scoped>
.campaign-folder {
    position: relative;
    isolation: isolate;
    display: block;
    container-type: inline-size;
    cursor: pointer;
}

.campaign-folder-copy {
    position: absolute;
    z-index: 2;
    inset: 52% 23% auto 13%;
    overflow-wrap: anywhere;
}

.campaign-folder:is(:hover, :focus-visible) h3 {
    text-decoration: underline;
}

.campaign-folder-copy h3 {
    overflow: hidden;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    font-size: clamp(0.9rem, 5cqi, 1.65rem);
}

.campaign-folder[data-campaign-theme='starwars'] .campaign-folder-copy {
    position: relative;
    inset: auto;
    padding: 0.6rem 0.8rem;
    border: 1px solid var(--starwars-border);
    border-radius: 0 0 0.4rem 0.4rem;
    background: var(--starwars-surface);
    color: var(--starwars-ink);
}

.campaign-folder[data-campaign-theme='starwars'] dt svg {
    color: var(--starwars-accent);
}

.campaign-folder-copy dl {
    display: flex;
    flex-wrap: wrap;
    gap: 0.1rem 0.55rem;
    margin-top: 0.25rem;
    font-size: clamp(0.7rem, 3.5cqi, 0.9rem);
    line-height: 1.15;
}

.campaign-folder-copy dl div,
.campaign-folder-copy dt {
    display: flex;
    align-items: baseline;
    gap: 0.3rem;
}

.campaign-folder-copy dl div {
    flex-wrap: wrap;
}

.campaign-folder-copy dt {
    align-items: center;
}

.campaign-folder-copy dt::after {
    content: ':';
}

.campaign-folder-copy dt svg {
    width: 0.9rem;
    height: 0.9rem;
    color: #794a20;
}

@container (max-width: 20rem) {
    .campaign-folder-copy h3 {
        -webkit-line-clamp: 1;
    }

    .campaign-folder-copy dt svg {
        display: none;
    }
}
</style>
