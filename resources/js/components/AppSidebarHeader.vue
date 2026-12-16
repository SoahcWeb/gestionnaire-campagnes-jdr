<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NavUser from '@/components/NavUser.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    campaignEntryUrl,
    campaignSections,
    isCampaignEntrySection,
    type CampaignSection,
} from '@/lib/campaignNavigation';
import type { CampaignEntry } from '@/lib/campaignNavigation';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/campaigns';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
const page = usePage();
const breadcrumbs = computed(() => {
    if (page.component !== 'Campaigns/Show') return props.breadcrumbs;

    const campaign = page.props.campaign as { id: number; name: string };
    const sectionKey = page.props.section as CampaignSection;
    const section = campaignSections[sectionKey];
    const entry = page.props.sectionItem as CampaignEntry | null;

    return [
        { title: 'Accueil', href: dashboard() },
        { title: 'Campagnes', href: index() },
        { title: campaign.name, href: show(campaign.id) },
        { title: section.title, href: section.route(campaign.id) },
        ...(entry && isCampaignEntrySection(sectionKey)
            ? [
                  {
                      title: entry.name,
                      href: campaignEntryUrl(sectionKey, campaign.id, entry.id),
                  },
              ]
            : []),
    ];
});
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
        <div class="flex min-w-0 items-center gap-2 py-2">
            <SidebarTrigger class="-ml-1 shrink-0" />
            <template v-if="!isDashboard && breadcrumbs.length > 0">
                <Breadcrumbs
                    class="min-w-0 wrap-anywhere"
                    :breadcrumbs="breadcrumbs"
                />
            </template>
        </div>
        <div v-if="isChronicles" class="dashboard-account">
            <NavUser in-header />
        </div>
    </header>
</template>
