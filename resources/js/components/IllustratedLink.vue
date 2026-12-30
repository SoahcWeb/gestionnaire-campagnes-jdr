<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    href?: InertiaLinkProps['href'];
    image: string;
}>();

const element = computed(() => {
    if (props.href === undefined) return 'button';

    return typeof props.href === 'string' && props.href.startsWith('#')
        ? 'a'
        : Link;
});
</script>

<template>
    <component
        :is="element"
        :type="element === 'button' ? 'button' : undefined"
        :href="href"
        class="illustrated-link"
    >
        <img :src="image" alt="" width="1490" height="238" />
        <span><slot /></span>
    </component>
</template>

<style scoped>
.illustrated-link {
    display: grid;
    isolation: isolate;
    grid-template-columns: minmax(0, 1fr);
    align-items: center;
    min-width: 0;
    min-height: 44px;
    border-radius: 0.4rem;
    color: var(--illustrated-link-color, #351c12);
    font-family: var(--font-heading);
    font-size: var(
        --illustrated-link-font-size,
        clamp(0.75rem, 1.65cqi, 0.95rem)
    );
    font-weight: 700;
    line-height: 1.05;
    text-decoration: none;
    transition: color 180ms ease;
}

.illustrated-link > * {
    grid-area: 1 / 1;
}

.illustrated-link img {
    z-index: 0;
    width: 100%;
    height: auto;
    transition: filter 150ms ease;
}

.illustrated-link span {
    z-index: 1;
    padding-inline: 25% 7%;
    text-align: center;
}

.illustrated-link:hover img {
    filter: brightness(1.08);
}

.illustrated-link:hover {
    color: var(--illustrated-link-hover, #54246f);
}

.illustrated-link:active {
    color: var(--illustrated-link-active, #401653);
}

.illustrated-link:focus-visible {
    outline: 2px solid #633713;
    outline-offset: 3px;
}

@media (prefers-reduced-motion: reduce) {
    .illustrated-link,
    .illustrated-link img {
        transition: none;
    }
}
</style>
