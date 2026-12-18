<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Apparence',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Apparence" />

    <section class="settings-panel space-y-6">
        <Heading
            variant="small"
            title="Apparence"
            description="Choisissez le thème de l’interface."
        />
        <AppearanceTabs />
    </section>
</template>
