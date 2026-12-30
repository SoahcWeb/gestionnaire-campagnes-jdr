<script setup lang="ts">
import { placeBannerUrl } from '@/lib/campaignPlaces';

defineProps<{
    artwork?: string;
    image: string;
    wide?: boolean;
}>();
</script>

<template>
    <header class="sheet-header" :class="{ 'sheet-header--wide': wide }">
        <div class="sheet-hero" :data-artwork="artwork ?? 'dnd5e'">
            <div class="sheet-hero-art">
                <div class="sheet-hero-illustration">
                    <img
                        v-if="wide"
                        :src="image"
                        class="sheet-hero-photo sheet-hero-photo--backdrop"
                        alt=""
                    />
                    <img :src="image" class="sheet-hero-photo" alt="" />
                </div>
                <slot name="image-actions" />
                <img
                    :src="placeBannerUrl(artwork)"
                    class="sheet-hero-frame"
                    width="2172"
                    height="724"
                    alt=""
                />
                <slot name="image-actions" />
            </div>
            <div class="sheet-hero-content">
                <slot />
            </div>
        </div>
        <slot name="actions" />
    </header>
</template>

<style scoped>
.sheet-header {
    --hero-gutter: clamp(0.5rem, 3cqi, 2rem);
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: clamp(0.75rem, 2cqi, 1.5rem);
    margin-block-start: 0.5rem;
}

:slotted(.sheet-edit-action) {
    flex: none;
    align-self: flex-end;
    margin-inline-end: var(--hero-gutter);
}

.sheet-hero {
    container: place-hero / inline-size;
    position: relative;
    display: grid;
    align-items: center;
    isolation: isolate;
    width: calc(100% - 2 * var(--hero-gutter));
    min-width: 0;
    max-width: 2172px;
    margin-inline-start: var(--hero-gutter);
    color: #382614;
}

@container campaign-entries (min-width: 48rem) {
    .sheet-hero {
        width: 86%;
    }
}

@container campaign-entries (min-width: 60rem) {
    .sheet-header {
        flex-direction: row;
        align-items: center;
    }

    .sheet-hero {
        flex: none;
        width: 70%;
    }

    :slotted(.sheet-edit-action) {
        align-self: center;
        margin-inline-end: 0;
    }
}

.sheet-hero-art {
    --illustration-top: 10%;
    --illustration-bottom: 11%;
    --illustration-right: 4.5%;
    position: relative;
    z-index: 0;
    min-width: 0;
    pointer-events: none;
}

.sheet-hero-art,
.sheet-hero-content {
    grid-area: 1 / 1;
}

.sheet-hero-frame {
    position: relative;
    z-index: 1;
    display: block;
    width: 100%;
    height: auto;
}

.sheet-hero-illustration {
    position: absolute;
    inset-block-start: var(--illustration-top);
    inset-inline-end: var(--illustration-right);
    /* The 3:1 frame converts the available height to one third of its width. */
    width: calc(
        (100% - var(--illustration-top) - var(--illustration-bottom)) * 1024 /
            1800
    );
    aspect-ratio: 1024 / 600;
}

/* Keep the original fade in place banners. */
.sheet-header:not(.sheet-header--wide) .sheet-hero-illustration {
    mask-image: linear-gradient(
        to right,
        transparent,
        rgb(0 0 0 / 45%) 14%,
        black 32%
    );
}

.sheet-hero[data-artwork='dnd5e'] .sheet-hero-art {
    --illustration-bottom: 8%;
    --illustration-right: 3.5%;
}

.sheet-hero[data-artwork='vampire'] .sheet-hero-art {
    --illustration-top: 9%;
    --illustration-bottom: 9%;
    --illustration-right: 3.5%;
}

.sheet-hero-photo {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;
}

:slotted(.sheet-hero-image-actions) {
    position: absolute;
    z-index: 2;
    inset-inline-end: 10%;
    inset-block-start: 18%;
    display: flex;
    gap: 8px;
    pointer-events: auto;
}

.sheet-hero-content {
    grid-area: 1 / 1;
}

.sheet-hero-frame {
    position: relative;
    z-index: 1;
    display: block;
    width: 100%;
    height: auto;
}

.sheet-hero-illustration {
    position: absolute;
    inset-block-start: var(--illustration-top);
    inset-inline-end: var(--illustration-right);
    /* The 3:1 frame converts the available height to one third of its width. */
    width: calc(
        (100% - var(--illustration-top) - var(--illustration-bottom)) * 1024 /
            1800
    );
    aspect-ratio: 1024 / 600;
}

.sheet-hero[data-artwork='dnd5e'] .sheet-hero-art {
    --illustration-bottom: 8%;
    --illustration-right: 3.5%;
}

.sheet-hero[data-artwork='vampire'] .sheet-hero-art {
    --illustration-top: 9%;
    --illustration-bottom: 9%;
    --illustration-right: 3.5%;
}

.sheet-hero-photo {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;
}

:slotted(.sheet-hero-image-actions) {
    position: absolute;
    z-index: 2;
    inset-inline-end: 10%;
    inset-block-start: 18%;
    display: flex;
    gap: 8px;
    pointer-events: auto;
}

.sheet-image-action {
    width: clamp(2rem, 8cqi, 2.75rem);
    height: clamp(2rem, 8cqi, 2.75rem);
    border: 1px solid var(--campaign-border);
}

.sheet-image-action[aria-disabled='true'] {
    cursor: wait;
}

.sheet-hero-content {
    --place-content-inset: 8cqi;
    position: relative;
    z-index: 2;
    width: 60%;
    min-width: 0;
    padding-block: 0.75rem;
    padding-inline: clamp(1rem, calc(var(--place-content-inset) + 2cqi), 8rem)
        clamp(0.5rem, 3cqi, 3rem);
    overflow-wrap: anywhere;
}

.sheet-hero[data-artwork='cthulhu'] .sheet-hero-content {
    --place-content-inset: 9cqi;
}

.sheet-hero[data-artwork='vampire'] .sheet-hero-content {
    --place-content-inset: 9.5cqi;
}

.sheet-hero-content :slotted(h1) {
    font-size: clamp(1.5rem, 3.8cqi, 3.5rem);
}

.sheet-hero-content :slotted(.chronicles-ornament) {
    width: 75%;
    max-width: 100%;
    color: inherit;
}

@container place-hero (width < 36rem) {
    :slotted(.sheet-hero-image-actions) {
        inset-inline-end: 9%;
        inset-block-start: 21%;
    }

    .sheet-hero-content {
        width: 57%;
        padding-block: 0.5rem;
        padding-inline: calc(var(--place-content-inset) + 1cqi) 0;
    }

    .sheet-hero-content :slotted(h1) {
        font-size: clamp(1rem, 4cqi, 1.5rem);
        line-height: 1.1;
    }

    .sheet-hero-content :slotted(.chronicles-ornament) {
        margin-block: 0.15rem;
        font-size: 0.875rem;
    }
}

.sheet-header--wide {
    margin-block-start: 0;
}

.sheet-header--wide .sheet-hero {
    grid-template-columns: minmax(0, 1fr);
    width: 100%;
    margin-inline-start: 0;
}

.sheet-header--wide .sheet-hero-art {
    align-self: stretch;
    min-height: calc(100cqi / 3);
}

.sheet-header--wide .sheet-hero-frame {
    position: absolute;
    inset: 0;
    height: 100%;
}

.sheet-header--wide .sheet-hero-illustration {
    inset: 7% 3.5% 7% 47%;
    width: auto;
    aspect-ratio: auto;
    overflow: hidden;
    border-radius: 0 9% 9% 0 / 0 14% 14% 0;
    background: #e6cca2;
}

/* Extend the scenery into any space left by the proportionally fitted image. */
.sheet-hero-photo--backdrop {
    object-fit: cover;
    filter: grayscale(1);
}

.sheet-header--wide .sheet-hero-illustration::after {
    position: absolute;
    inset: 0;
    background: linear-gradient(to right, #e6cca2, transparent 24%);
    content: '';
}

.sheet-header--wide .sheet-hero-content {
    width: 63%;
    padding-block: clamp(0.65rem, 3cqi, 2rem);
}

@container place-hero (width < 36rem) {
    .sheet-header--wide .sheet-hero-content {
        padding-inline-end: 0;
    }
}
</style>
