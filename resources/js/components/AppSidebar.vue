<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarDays,
    Dices,
    FolderGit2,
    House,
    LibraryBig,
    Mountain,
    Settings,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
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
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/campaigns';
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

    return page.props.campaign as { id: number } | undefined;
});

const campaignSections = [
    { title: 'Joueurs', anchor: 'joueurs', icon: Users },
    { title: 'Lieux', anchor: 'lieux', icon: Mountain },
    { title: 'Quêtes', anchor: 'quetes', icon: BookOpen },
];

const unavailableSections = [
    { title: 'Systèmes de jeu', icon: Dices },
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
                        <SidebarMenuSub v-if="campaign">
                            <SidebarMenuSubItem
                                v-for="item in campaignSections"
                                :key="item.title"
                            >
                                <a
                                    :href="
                                        show.url(campaign.id) +
                                        '#' +
                                        item.anchor
                                    "
                                    class="dashboard-sidebar-unavailable rounded-sm hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                                    @click="setOpenMobile(false)"
                                >
                                    <component
                                        :is="item.icon"
                                        aria-hidden="true"
                                    />
                                    {{ item.title }}
                                </a>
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
