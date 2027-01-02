<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    label: string;
    page: {
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();
</script>

<template>
    <nav
        v-if="page.last_page > 1"
        :aria-label="label"
        class="mt-3 flex flex-wrap items-center gap-3 text-sm"
    >
        <Link
            v-if="page.prev_page_url"
            :href="page.prev_page_url"
            preserve-scroll
            class="underline"
            >Précédent</Link
        >
        <span>Page {{ page.current_page }} sur {{ page.last_page }}</span>
        <Link
            v-if="page.next_page_url"
            :href="page.next_page_url"
            preserve-scroll
            class="underline"
            >Suivant</Link
        >
    </nav>
</template>
