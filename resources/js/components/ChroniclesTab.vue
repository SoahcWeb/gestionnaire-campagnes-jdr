<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';

defineProps<{
    href?: InertiaLinkProps['href'];
    description?: string;
}>();
</script>

<template>
    <component
        :is="href ? Link : description ? 'div' : 'h2'"
        :href="href"
        class="chronicles-tab"
    >
        <img
            src="/images/shared/tabs/onglet-vide-chroniques.png"
            class="chronicles-tab-art"
            alt=""
            aria-hidden="true"
            width="2172"
            height="724"
        />
        <component
            :is="description && !href ? 'h2' : 'span'"
            class="chronicles-tab-title"
        >
            <slot />
        </component>
        <span v-if="description" class="chronicles-tab-description">
            {{ description }}
        </span>
    </component>
</template>

<style scoped>
.chronicles-tab {
    position: relative;
    isolation: isolate;
    display: grid;
    place-content: center;
    justify-items: center;
    gap: 0.2rem;
    width: fit-content;
    min-width: min(100%, 8.5rem);
    max-width: min(100%, 24rem);
    margin-inline: auto;
    padding: 0.25rem clamp(1.25rem, 3vw, 2rem);
    /* Retain the painted frame and trim only the transparent vertical bands. */
    aspect-ratio: 2172 / 468;
    overflow: clip;
    color: #382110;
    text-align: center;
}

.chronicles-tab-art {
    position: absolute;
    z-index: -1;
    inset: 50% 0 auto;
    transform: translateY(-49.17%);
    width: 100%;
    height: auto;
    pointer-events: none;
}

.chronicles-tab-title,
.chronicles-tab-description {
    min-width: 0;
    font-size: clamp(0.85rem, 3.8vw, 1.2rem);
    line-height: 1.12;
    text-wrap: balance;
}

.chronicles-tab-title {
    font-family: var(--font-heading);
    font-weight: 700;
}

.chronicles-tab-description {
    font-family: var(--font-body);
    font-size: clamp(0.7rem, 2.8vw, 0.875rem);
    font-weight: 400;
}

a.chronicles-tab:is(:hover, [aria-current='page']) .chronicles-tab-title {
    text-decoration: underline;
    text-underline-offset: 0.2em;
}
</style>
