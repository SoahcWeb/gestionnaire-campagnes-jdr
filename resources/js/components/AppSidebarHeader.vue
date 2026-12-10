<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NavUser from '@/components/NavUser.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
const page = usePage();
const isDashboard = computed(() => page.component === 'Dashboard');
const isChronicles = computed(
    () =>
        isDashboard.value ||
        (page.component.startsWith('Campaigns/') &&
            page.component !== 'Campaigns/Forbidden'),
);
</script>

<template>
    <header
        :class="{ 'dashboard-topbar': isChronicles }"
        class="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="!isDashboard && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <div v-if="isChronicles" class="dashboard-account">
            <NavUser in-header />
        </div>
    </header>
</template>
