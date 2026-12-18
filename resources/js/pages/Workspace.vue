<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import WorkspaceBackground from '@/components/WorkspaceBackground.vue';

defineProps<{ title: string; background: string }>();
</script>

<template>
    <Head :title="title" />

    <div class="chronicles chronicles-workspace illustrated-workspace">
        <WorkspaceBackground :image="background" />
        <header class="workspace-heading">
            <h1>{{ title }}</h1>
            <div class="chronicles-ornament" aria-hidden="true">✦</div>
        </header>
    </div>
</template>
