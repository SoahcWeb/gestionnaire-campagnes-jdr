<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    campaignId: number;
    imageUrl: string;
    frameId?: string | null;
    frameImage?: string | null;
    fullFrame?: boolean;
    theme?: string;
}>();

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

const standaloneFrame = computed(
    () => !props.frameImage && !props.fullFrame && props.theme === 'starwars',
);
const frame = computed(
    () =>
        frames.find(({ id }) => id === props.frameId) ??
        frames[(props.campaignId - 1) % frames.length],
);
</script>

<template>
    <span
        class="campaign-artwork"
        :class="{
            'campaign-artwork--illustrated': frameImage || fullFrame,
            'campaign-artwork--standalone': standaloneFrame,
        }"
        aria-hidden="true"
    >
        <img
            class="campaign-folder-cover"
            :class="{
                'campaign-folder-cover--royal':
                    (frameImage ? frameId : frame.id) === 'royal',
            }"
            :src="imageUrl"
            alt=""
            loading="lazy"
            decoding="async"
        />
        <img
            v-if="standaloneFrame"
            class="campaign-folder-frame"
            src="/images/campaigns/maps/campaign-map-starwars.png"
            width="1448"
            height="1086"
            alt=""
            loading="lazy"
            decoding="async"
        />
        <img
            v-else
            class="campaign-folder-frame"
            :src="frameImage ?? frame.src"
            :width="frameImage ? 1586 : frame.width"
            height="992"
            alt=""
            loading="lazy"
            decoding="async"
        />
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

.campaign-artwork--illustrated .campaign-folder-cover {
    inset: 8% 2.5% auto 16%;
    height: 42%;
    width: 81.5%;
}

.campaign-artwork--illustrated .campaign-folder-frame {
    aspect-ratio: 1586 / 992;
}

.campaign-artwork--illustrated .campaign-folder-cover--royal {
    left: 13%;
    width: 84.5%;
}

.campaign-artwork--standalone .campaign-folder-cover {
    z-index: 2;
    inset: 9% 6% auto;
    width: 88%;
    height: 57%;
}

.campaign-artwork--standalone
    .campaign-folder-cover:not([src^='/images/campaigns/campaign-default-']) {
    mask-image: radial-gradient(ellipse at center, black 62%, transparent 76%);
}

/* Clip around the corner ornaments and top medallion without fading the cover. */
.campaign-artwork--standalone
    .campaign-folder-cover[src^='/images/campaigns/campaign-default-'] {
    clip-path: polygon(
        0 16%,
        6% 0,
        44% 0,
        47% 8%,
        53% 8%,
        56% 0,
        94% 0,
        100% 16%,
        100% 100%,
        0 100%
    );
}

.campaign-folder-frame {
    position: relative;
    z-index: 1;
    width: 100%;
    height: auto;
    object-fit: contain;
}
</style>
