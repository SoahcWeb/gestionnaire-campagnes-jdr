<script setup lang="ts">
import { computed } from 'vue';
import ChroniclesTab from '@/components/ChroniclesTab.vue';
import PageBanner from '@/components/PageBanner.vue';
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
        title: 'Apparence',
        href: editAppearance(),
    },
];

const { isCurrentUrl } = useCurrentUrl();
const bannerTitle = computed(() => {
    if (isCurrentUrl(editSecurity())) return 'Paramètres de sécurité';
    if (isCurrentUrl(editAppearance())) return 'Paramètres d’apparence';
    return 'Votre espace personnel';
});
</script>

<template>
    <div class="chronicles chronicles-workspace illustrated-workspace">
        <WorkspaceBackground
            image="/images/settings/parametres-background.png"
        />
        <PageBanner
            :title="bannerTitle"
            :subtitle="
                isCurrentUrl(editProfile())
                    ? 'Personnalisez votre profil et gérez les préférences de votre compte.'
                    : undefined
            "
        />

        <div class="settings-content">
            <nav
                class="settings-panel settings-tab-navigation"
                aria-label="Rubriques des paramètres"
            >
                <ChroniclesTab
                    v-for="item in sidebarNavItems"
                    :key="toUrl(item.href)"
                    :href="item.href"
                    :aria-current="isCurrentUrl(item.href) ? 'page' : undefined"
                >
                    {{ item.title }}
                </ChroniclesTab>
            </nav>

            <div class="min-w-0 space-y-5"><slot /></div>
        </div>
    </div>
</template>

<style scoped>
.settings-tab-navigation {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 8rem), 1fr));
    justify-items: center;
    padding: 0.5rem;
}
</style>
