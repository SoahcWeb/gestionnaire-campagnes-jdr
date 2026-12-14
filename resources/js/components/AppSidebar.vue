<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarDays,
    ChevronDown,
    Crown,
    Dices,
    FolderGit2,
    House,
    LibraryBig,
    Settings,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { campaignSections } from '@/lib/campaignNavigation';
import { dashboard } from '@/routes';
import { index } from '@/routes/campaigns';
import { edit } from '@/routes/profile';
import type { NavItem } from '@/types';

const page = usePage();
const isDashboard = computed(() => page.component === 'Dashboard');
const isCampaignList = computed(() => page.component === 'Campaigns/Index');
const isChronicles = computed(
    () =>
        isDashboard.value ||
        isCampaignList.value ||
        page.component === 'Campaigns/Show',
);
const { setOpenMobile } = useSidebar();

const campaign = computed(() => {
    if (page.component !== 'Campaigns/Show') {
        return null;
    }

    return page.props.campaign as { id: number };
});

const navigationCampaigns = computed(
    () => page.props.navigationCampaigns as { id: number; name: string }[],
);
const openCampaign = ref<number | null>(null);
watch(
    [() => campaign.value?.id, () => page.props.section],
    () => {
        openCampaign.value = campaign.value?.id ?? null;
    },
    { immediate: true },
);

const unavailableSections = [
    { title: 'Mes parties', icon: Dices },
    { title: 'Calendrier', icon: CalendarDays },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar
        :collapsible="isChronicles ? 'offcanvas' : 'icon'"
        :variant="isChronicles ? 'sidebar' : 'inset'"
        :class="{ 'dashboard-sidebar-frame': isChronicles }"
    >
        <img
            v-if="isChronicles"
            class="dashboard-sidebar-art"
            src="/images/dashboard/sidebar-chroniques-bg.png"
            alt=""
            aria-hidden="true"
        />
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link
                            :href="dashboard()"
                            :class="{ 'dashboard-sidebar-brand': isChronicles }"
                            @click="setOpenMobile(false)"
                        >
                            <template v-if="isChronicles">
                                <img
                                    src="/images/landing/logo-dragon.png"
                                    alt=""
                                    class="dashboard-sidebar-logo"
                                />
                                <span>Chroniques</span>
                                <small
                                    >Gestionnaire de campagnes<br />de jeu de
                                    rôle</small
                                >
                            </template>
                            <AppLogo v-else />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <nav
                aria-label="Navigation principale"
                class="dashboard-sidebar-nav"
            >
                <div
                    v-if="isChronicles"
                    class="chronicles-ornament"
                    aria-hidden="true"
                >
                    ✦
                </div>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isDashboard"
                            tooltip="Accueil"
                        >
                            <Link
                                :href="dashboard()"
                                :aria-current="isDashboard ? 'page' : undefined"
                                @click="setOpenMobile(false)"
                            >
                                <House aria-hidden="true" />
                                <span>Accueil</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCampaignList || !!campaign"
                            tooltip="Campagnes"
                        >
                            <Link
                                :href="index()"
                                :aria-current="
                                    isCampaignList ? 'page' : undefined
                                "
                                @click="setOpenMobile(false)"
                            >
                                <LibraryBig aria-hidden="true" />
                                <span>Campagnes</span>
                            </Link>
                        </SidebarMenuButton>
                        <SidebarMenuSub v-if="navigationCampaigns.length">
                            <SidebarMenuSubItem
                                v-for="entry in navigationCampaigns"
                                :key="entry.id"
                            >
                                <SidebarMenuSubButton
                                    as="button"
                                    type="button"
                                    class="w-full text-left"
                                    :is-active="campaign?.id === entry.id"
                                    :aria-expanded="openCampaign === entry.id"
                                    :aria-controls="'campaign-menu-' + entry.id"
                                    @click="
                                        openCampaign =
                                            openCampaign === entry.id
                                                ? null
                                                : entry.id
                                    "
                                >
                                    <Crown aria-hidden="true" />
                                    <span class="min-w-0 flex-1 truncate">{{
                                        entry.name
                                    }}</span>
                                    <ChevronDown
                                        aria-hidden="true"
                                        :class="{
                                            'rotate-180':
                                                openCampaign === entry.id,
                                        }"
                                    />
                                </SidebarMenuSubButton>
                                <SidebarMenuSub
                                    v-show="openCampaign === entry.id"
                                    :id="'campaign-menu-' + entry.id"
                                    class="mx-1 pr-0"
                                >
                                    <SidebarMenuSubItem
                                        v-for="(item, key) in campaignSections"
                                        :key="key"
                                    >
                                        <SidebarMenuSubButton
                                            as-child
                                            :is-active="
                                                campaign?.id === entry.id &&
                                                page.props.section === key
                                            "
                                        >
                                            <Link
                                                :href="item.route(entry.id)"
                                                :aria-current="
                                                    campaign?.id === entry.id &&
                                                    page.props.section === key
                                                        ? 'page'
                                                        : undefined
                                                "
                                                @click="setOpenMobile(false)"
                                            >
                                                <component
                                                    :is="item.icon"
                                                    aria-hidden="true"
                                                />
                                                <span>{{ item.title }}</span>
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                </SidebarMenuSub>
                            </SidebarMenuSubItem>
                        </SidebarMenuSub>
                    </SidebarMenuItem>
                    <SidebarMenuItem
                        v-for="item in unavailableSections"
                        :key="item.title"
                        class="group-data-[collapsible=icon]:hidden"
                    >
                        <span
                            class="dashboard-sidebar-unavailable"
                            aria-disabled="true"
                        >
                            <component :is="item.icon" aria-hidden="true" />
                            {{ item.title }}
                        </span>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child tooltip="Paramètres">
                            <Link
                                :href="edit()"
                                :aria-current="
                                    page.component === 'settings/Profile'
                                        ? 'page'
                                        : undefined
                                "
                                @click="setOpenMobile(false)"
                            >
                                <Settings aria-hidden="true" />
                                <span>Paramètres</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <div
                    v-if="isChronicles"
                    class="chronicles-ornament"
                    aria-hidden="true"
                >
                    ✦
                </div>
            </nav>
        </SidebarContent>

        <SidebarFooter v-if="!isChronicles">
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
