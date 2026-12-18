<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import WorkspaceBackground from '@/components/WorkspaceBackground.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profil',
        href: editProfile(),
    },
    {
        title: 'Sécurité',
        href: editSecurity(),
    },
    {
        title: 'Appearance',
        href: editAppearance(),
    },
];

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <div class="chronicles chronicles-workspace illustrated-workspace">
        <WorkspaceBackground
            image="/images/settings/parametres-background.png"
        />
        <header class="workspace-heading">
            <h1>Paramètres</h1>
            <div class="chronicles-ornament" aria-hidden="true">✦</div>
        </header>

        <div class="settings-content">
            <nav
                class="settings-panel settings-navigation"
                aria-label="Rubriques des paramètres"
            >
                <Link
                    v-for="item in sidebarNavItems"
                    :key="toUrl(item.href)"
                    :href="item.href"
                    :aria-current="isCurrentUrl(item.href) ? 'page' : undefined"
                >
                    {{ item.title }}
                </Link>
            </nav>

            <div class="min-w-0 space-y-5"><slot /></div>
        </div>
    </div>
</template>
