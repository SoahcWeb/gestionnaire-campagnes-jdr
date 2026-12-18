<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    title: string;
    image: string;
    plaque?: string;
    counts: { label: string; icon: Component }[];
}>();
</script>

<template>
    <header class="campaign-section-heading campaign-section-panorama">
        <div class="campaign-section-panorama-art">
            <img :src="image" alt="" width="2172" height="379" />
            <div class="campaign-section-panorama-title">
                <h1>{{ title }}</h1>
                <div class="chronicles-ornament" aria-hidden="true">✦</div>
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
