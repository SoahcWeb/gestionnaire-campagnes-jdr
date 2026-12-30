<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    title: string;
    subtitle?: string;
    image: string;
    plaque?: string;
    counts?: { label: string; icon: Component }[];
}>();
</script>

<template>
    <header
        class="campaign-section-heading campaign-section-panorama"
        :class="{ 'campaign-section-panorama--with-subtitle': subtitle }"
    >
        <div class="campaign-section-panorama-art">
            <img :src="image" alt="" width="2172" height="379" />
            <div class="campaign-section-panorama-title">
                <div class="campaign-section-panorama-label">
                    <h1>{{ title }}</h1>
                    <div class="chronicles-ornament" aria-hidden="true">✦</div>
                </div>
                <p v-if="subtitle" class="campaign-section-panorama-subtitle">
                    {{ subtitle }}
                </p>
            </div>
        </div>
        <ul v-if="plaque" class="campaign-section-counts" :aria-label="title">
            <li
                v-for="{ label, icon } in counts"
                :key="label"
                class="campaign-section-count"
            >
                <img :src="plaque" alt="" width="2172" height="724" />
                <span>
                    <component :is="icon" aria-hidden="true" />
                    {{ label }}
                </span>
            </li>
        </ul>
    </header>
</template>

<style scoped>
.campaign-section-panorama--with-subtitle .campaign-section-panorama-art {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    container-type: inline-size;
}

.campaign-section-panorama--with-subtitle .campaign-section-panorama-art > img {
    grid-area: 1 / 1;
}

.campaign-section-panorama--with-subtitle .campaign-section-panorama-title {
    position: static;
    display: grid;
    grid-area: 1 / 1;
    align-self: center;
    justify-items: center;
    gap: clamp(0.125rem, 0.45cqi, 0.5rem);
    width: 28%;
    margin-inline-start: 3%;
    transform: none;
    text-align: center;
}

.campaign-section-panorama--with-subtitle h1 {
    font-size: clamp(0.8125rem, 3cqi, 4rem);
    white-space: nowrap;
}

.campaign-section-panorama--with-subtitle .chronicles-ornament {
    margin-block-start: 0;
}

.campaign-section-panorama-subtitle {
    font-size: clamp(0.6875rem, 1.2cqi, 1rem);
    line-height: 1.2;
}

@container (max-width: 30rem) {
    .campaign-section-panorama--with-subtitle .campaign-section-panorama-title {
        display: contents;
    }

    .campaign-section-panorama--with-subtitle .campaign-section-panorama-label {
        grid-area: 1 / 1;
        align-self: center;
        width: 28%;
        margin-inline-start: 3%;
        text-align: center;
    }

    .campaign-section-panorama--with-subtitle h1 {
        white-space: normal;
    }

    .campaign-section-panorama--with-subtitle .chronicles-ornament {
        margin-block-start: 0.125rem;
    }

    .campaign-section-panorama-subtitle {
        justify-self: center;
        margin-block-start: 0.375rem;
        padding: 0.2rem 0.5rem;
        border-radius: 0.3rem;
        background: var(--campaign-surface);
    }
}

.campaign-section-panorama--with-subtitle .campaign-section-panorama-label {
    display: grid;
    justify-items: center;
    gap: inherit;
    max-width: 100%;
}
</style>
