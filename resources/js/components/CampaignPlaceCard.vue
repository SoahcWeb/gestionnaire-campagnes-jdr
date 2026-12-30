<script setup lang="ts">
import { computed, ref, watchPostEffect } from 'vue';
import { placeCardFrameUrl } from '@/lib/campaignPlaces';
import type { PlaceCardFrame } from '@/lib/campaignPlaces';

const props = defineProps<{
    title: string;
    frame: PlaceCardFrame;
    system?: string;
    fallbackFrame?: string;
    private?: boolean;
}>();

const frameUrl = computed(() => placeCardFrameUrl(props.frame, props.system));
const failedUrl = ref<string>();
const frameImage = ref<HTMLImageElement>();
const illustrated = computed(
    () => frameUrl.value && frameUrl.value !== failedUrl.value,
);

watchPostEffect(() => {
    const image = frameImage.value;
    if (image?.complete && !image.naturalWidth)
        failedUrl.value = frameUrl.value;
});
</script>

<template>
    <section
        class="place-sheet-card"
        :class="
            illustrated ? 'place-sheet-card--illustrated' : 'chronicles-card'
        "
        :style="{ borderImageSource: illustrated ? undefined : fallbackFrame }"
    >
        <img
            v-if="illustrated"
            :key="frameUrl"
            ref="frameImage"
            :src="frameUrl"
            alt=""
            hidden
            @error="failedUrl = frameUrl"
        />
        <span
            v-if="illustrated"
            class="place-sheet-card-frame"
            :style="{ borderImageSource: `url(${frameUrl})` }"
            aria-hidden="true"
        />
        <header
            class="place-sheet-card-heading"
            :data-long-title="title.length > 23 || undefined"
        >
            <h2>
                <slot name="icon" />
                {{ title }}
            </h2>
        </header>
        <div class="place-sheet-card-content">
            <div
                v-if="props.private || $slots.actions"
                class="place-sheet-card-actions"
            >
                <span
                    v-if="props.private"
                    class="campaign-badge"
                    data-tone="private"
                    >Privé</span
                >
                <slot name="actions" />
            </div>
            <slot />
        </div>
    </section>
</template>

<style scoped>
.place-sheet-card {
    position: relative;
    min-width: 0;
    container-type: inline-size;
    overflow-wrap: anywhere;
}

.place-sheet-card--illustrated {
    --frame-scale: min(100cqi, var(--sheet-card-frame-max, 100cqi));
    --frame-top: calc(var(--frame-scale) * 285 / 1536);
    --frame-bottom: calc(var(--frame-scale) * 350 / 1536);
    --frame-edge: calc(var(--frame-scale) * 40 / 1536);
    isolation: isolate;
    background-color: var(--campaign-surface);
}

.place-sheet-card-frame {
    position: absolute;
    z-index: -1;
    inset: 0;
    border: 1px solid transparent;
    border-image-slice: 285 40 350 fill;
    border-image-width: var(--frame-top) var(--frame-edge) var(--frame-bottom);
    border-image-repeat: stretch;
    pointer-events: none;
}

.place-sheet-card-heading h2 {
    font-size: clamp(1.05rem, 4cqi, 1.45rem);
    text-align: center;
}

.place-sheet-card-heading :slotted(svg) {
    display: inline-block;
    width: 0.9em;
    height: 0.9em;
    vertical-align: -0.05em;
}

.place-sheet-card--illustrated .place-sheet-card-heading {
    position: relative;
    height: var(--frame-top);
}

.place-sheet-card--illustrated .place-sheet-card-heading h2 {
    position: absolute;
    top: calc(var(--frame-scale) * 151 / 1536);
    left: 50%;
    width: 49%;
    transform: translate(-50%, -50%);
    font-size: clamp(0.7rem, 3.65cqi, 1.45rem);
    line-height: 1.05;
    text-wrap: balance;
}

.place-sheet-card--illustrated [data-long-title] h2 {
    font-size: clamp(0.65rem, 3.15cqi, 1.3rem);
    transform: translate(-50%, -50%) scaleX(0.88);
}

.place-sheet-card-content {
    display: grid;
    gap: 0.6rem;
    padding-top: 0.6rem;
}

.place-sheet-card--illustrated .place-sheet-card-content {
    padding: 0.4rem clamp(1rem, 4cqi, 1.75rem)
        calc(var(--frame-bottom) + 0.45rem);
}

.place-sheet-card-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 0.5rem;
}
</style>
