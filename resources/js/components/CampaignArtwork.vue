<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    campaignId: number;
    frameId?: string | null;
    theme?: string;
}>();

const covers = [
    '/images/dashboard/campaign-cite-royale.png',
    '/images/dashboard/campaign-foret-ancienne.png',
    '/images/dashboard/campaign-montagnes-neigees.png',
    '/images/dashboard/campaign-cote-navire.png',
] as const;

const frames = [
    {
        id: 'royal',
        src: '/images/dashboard/campaign-frames/campaign-frame-royal.png',
        width: 1586,
    },
    {
        id: 'forest',
        src: '/images/dashboard/campaign-frames/campaign-frame-forest.png',
        width: 1586,
    },
    {
        id: 'mountain',
        src: '/images/dashboard/campaign-frames/campaign-frame-mountain.png',
        width: 1585,
    },
    {
        id: 'nautical',
        src: '/images/dashboard/campaign-frames/campaign-frame-nautical.png',
        width: 1585,
    },
] as const;

const coverIndex = computed(() => (props.campaignId - 1) % covers.length);
const frame = computed(
    () =>
        frames.find(({ id }) => id === props.frameId) ??
        frames[(props.campaignId - 1) % frames.length],
);
</script>

<template>
    <span class="campaign-artwork" aria-hidden="true">
        <img
            v-if="theme === 'starwars'"
            class="campaign-folder-frame"
            src="/images/campaigns/maps/campaign-map-starwars.png"
            width="1448"
            height="1086"
            alt=""
            loading="lazy"
            decoding="async"
        />
        <template v-else>
            <img
                class="campaign-folder-cover"
                :class="{
                    'campaign-folder-cover--royal': frame.id === 'royal',
                }"
                :src="covers[coverIndex]"
                alt=""
                loading="lazy"
                decoding="async"
            />
            <img
                class="campaign-folder-frame"
                :src="frame.src"
                :width="frame.width"
                height="992"
                alt=""
                loading="lazy"
                decoding="async"
            />
        </template>
    </span>
</template>

<style scoped>
.campaign-artwork {
    position: relative;
    display: block;
}

.campaign-folder-cover,
.campaign-folder-frame {
    display: block;
    pointer-events: none;
}

.campaign-folder-cover {
    position: absolute;
    inset: 8% 5% auto 20%;
    width: 75%;
    height: 42%;
    object-fit: cover;
}

.campaign-folder-cover--royal {
    left: 16%;
    width: 79%;
}

.campaign-folder-frame {
    position: relative;
    z-index: 1;
    width: 100%;
    height: auto;
    object-fit: contain;
}
</style>
