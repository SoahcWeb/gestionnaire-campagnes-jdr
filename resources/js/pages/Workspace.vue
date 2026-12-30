<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageBanner from '@/components/PageBanner.vue';
import WorkspaceBackground from '@/components/WorkspaceBackground.vue';

defineProps<{ title: string; subtitle: string; background: string }>();
</script>

<template>
    <Head :title="title" />

    <div class="chronicles chronicles-workspace illustrated-workspace">
        <WorkspaceBackground :image="background" />
        <PageBanner :title="title" :subtitle="subtitle" />
    </div>
</template>
