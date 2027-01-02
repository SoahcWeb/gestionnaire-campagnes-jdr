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
    ShieldCheck,
    Users,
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
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import {
    campaignEntryUrl,
    campaignSections,
    isCampaignEntrySection,
} from '@/lib/campaignNavigation';
import type {
    CampaignEntry,
    CampaignEntrySection,
} from '@/lib/campaignNavigation';
import { calendar, community, dashboard, myGames } from '@/routes';
import { index } from '@/routes/campaigns';
import { edit } from '@/routes/profile';
import type { NavItem } from '@/types';

const page = usePage();
const isDashboard = computed(() => page.component === 'Dashboard');
const isCampaignList = computed(() => page.component === 'Campaigns/Index');
const isSettings = computed(() => page.component.startsWith('settings/'));
const isChronicles = computed(
    () =>
        isDashboard.value ||
        isCampaignList.value ||
        isSettings.value ||
        page.component === 'Administration/Index' ||
        page.component === 'Workspace' ||
        page.component === 'Calendar' ||
        page.component === 'Campaigns/Show',
);
const { setOpenMobile } = useSidebar();
const { isCurrentUrl } = useCurrentUrl();

const campaign = computed(() => {
    if (page.component !== 'Campaigns/Show') {
        return null;
    }

    return page.props.campaign as { id: number };
});

const navigationCampaigns = computed(
    () =>
        page.props.navigationCampaigns as (CampaignEntry & {
            places: CampaignEntry[];
            quests: CampaignEntry[];
        })[],
);
const activeEntry = computed(
    () => page.props.sectionItem as CampaignEntry | null,
);
const openCampaign = ref<number | null>(null);
const openSections = ref<Record<string, boolean>>({});

function isActiveEntry(
    campaignId: number,
    section: CampaignEntrySection,
    entryId: number,
) {
    return (
        campaign.value?.id === campaignId &&
        page.props.section === section &&
        activeEntry.value?.id === entryId
    );
}

watch(
    [
        () => campaign.value?.id,
        () => page.props.section,
        () => activeEntry.value?.id,
    ],
    ([id, section]) => {
        openCampaign.value = id ?? null;
        if (id && isCampaignEntrySection(section)) {
            openSections.value[`${id}-${section}`] = true;
        }
    },
    { immediate: true },
);

const workspaceLinks = computed(() => [
    { title: 'Mes parties', icon: Dices, href: myGames() },
    { title: 'Calendrier', icon: CalendarDays, href: calendar() },
    { title: 'Communauté', icon: Users, href: community() },
    ...(page.props.auth.capabilities.access_administration
        ? [{ title: 'Administration', icon: ShieldCheck, href: '/admin' }]
        : []),
]);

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
        <SidebarHeader :class="{ 'dashboard-sidebar-header': isChronicles }">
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
                                <span class="dashboard-sidebar-title"
                                    >Chroniques</span
                                >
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
                                        <div class="flex items-center gap-1">
                                            <SidebarMenuSubButton
                                                as-child
                                                :is-active="
                                                    campaign?.id === entry.id &&
                                                    page.props.section === key
                                                "
                                            >
                                                <Link
                                                    class="aria-[current=page]:underline"
                                                    :href="item.route(entry.id)"
                                                    :aria-current="
                                                        campaign?.id ===
                                                            entry.id &&
                                                        page.props.section ===
                                                            key &&
                                                        !activeEntry
                                                            ? 'page'
                                                            : undefined
                                                    "
                                                    @click="
                                                        setOpenMobile(false)
                                                    "
                                                >
                                                    <component
                                                        :is="item.icon"
                                                        aria-hidden="true"
                                                    />
                                                    <span>{{
                                                        item.title
                                                    }}</span>
                                                </Link>
                                            </SidebarMenuSubButton>
                                            <button
                                                v-if="
                                                    isCampaignEntrySection(
                                                        key,
                                                    ) && entry[key].length
                                                "
                                                type="button"
                                                class="shrink-0 rounded p-1 text-sidebar-foreground hover:bg-sidebar-accent"
                                                :aria-label="`Sous-menu ${item.title}`"
                                                :aria-expanded="
                                                    !!openSections[
                                                        `${entry.id}-${key}`
                                                    ]
                                                "
                                                :aria-controls="`campaign-entries-${entry.id}-${key}`"
                                                @click="
                                                    openSections[
                                                        `${entry.id}-${key}`
                                                    ] =
                                                        !openSections[
                                                            `${entry.id}-${key}`
                                                        ]
                                                "
                                            >
                                                <ChevronDown
                                                    :class="{
                                                        'rotate-180':
                                                            openSections[
                                                                `${entry.id}-${key}`
                                                            ],
                                                    }"
                                                    class="size-4"
                                                    aria-hidden="true"
                                                />
                                            </button>
                                        </div>
                                        <SidebarMenuSub
                                            v-if="
                                                isCampaignEntrySection(key) &&
                                                entry[key].length
                                            "
                                            v-show="
                                                openSections[
                                                    `${entry.id}-${key}`
                                                ]
                                            "
                                            :id="`campaign-entries-${entry.id}-${key}`"
                                            class="mx-1 pr-0"
                                        >
                                            <SidebarMenuSubItem
                                                v-for="record in entry[key]"
                                                :key="record.id"
                                            >
                                                <SidebarMenuSubButton
                                                    as-child
                                                    :is-active="
                                                        isActiveEntry(
                                                            entry.id,
                                                            key,
                                                            record.id,
                                                        )
                                                    "
                                                >
                                                    <Link
                                                        :href="
                                                            campaignEntryUrl(
                                                                key,
                                                                entry.id,
                                                                record.id,
                                                            )
                                                        "
                                                        class="aria-[current=page]:underline"
                                                        :aria-current="
                                                            isActiveEntry(
                                                                entry.id,
                                                                key,
                                                                record.id,
                                                            )
                                                                ? 'page'
                                                                : undefined
                                                        "
                                                        @click="
                                                            setOpenMobile(false)
                                                        "
                                                    >
                                                        <span
                                                            :title="record.name"
                                                            >{{
                                                                record.name
                                                            }}</span
                                                        >
                                                    </Link>
                                                </SidebarMenuSubButton>
                                            </SidebarMenuSubItem>
                                        </SidebarMenuSub>
                                    </SidebarMenuSubItem>
                                </SidebarMenuSub>
                            </SidebarMenuSubItem>
                        </SidebarMenuSub>
                    </SidebarMenuItem>
                    <SidebarMenuItem
                        v-for="item in workspaceLinks"
                        :key="item.title"
                    >
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(item.href)"
                            :tooltip="item.title"
                        >
                            <Link
                                :href="item.href"
                                :aria-current="
                                    isCurrentUrl(item.href) ? 'page' : undefined
                                "
                                @click="setOpenMobile(false)"
                            >
                                <component :is="item.icon" aria-hidden="true" />
                                <span>{{ item.title }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isSettings"
                            tooltip="Paramètres"
                        >
                            <Link
                                :href="edit()"
                                :aria-current="
                                    page.component === 'settings/Profile'
                                        ? 'page'
                                        : isSettings
                                          ? 'location'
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
