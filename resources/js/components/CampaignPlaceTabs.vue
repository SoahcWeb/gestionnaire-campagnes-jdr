<script setup lang="ts">
import { Eye, FileText, Image, Link2, LockKeyhole } from '@lucide/vue';
import { TabsList, TabsRoot, TabsTrigger } from 'reka-ui';

defineProps<{ showSecrets: boolean }>();
const activeTab = defineModel<string>({ default: 'general' });
const tabs = [
    { key: 'general', label: 'Général', icon: FileText },
    { key: 'description', label: 'Description', icon: Eye },
    { key: 'links', label: 'Liens', icon: Link2 },
    { key: 'secrets', label: 'Secrets', icon: LockKeyhole },
    { key: 'image', label: 'Image', icon: Image },
];
</script>

<template>
    <TabsRoot v-model="activeTab" activation-mode="automatic" class="min-w-0">
        <TabsList aria-label="Informations du lieu" class="place-tab-list">
            <template v-for="tab in tabs" :key="tab.key">
                <TabsTrigger
                    v-if="tab.key !== 'secrets' || showSecrets"
                    :value="tab.key"
                    class="place-tab"
                >
                    <component
                        :is="tab.icon"
                        class="size-4"
                        aria-hidden="true"
                    />
                    {{ tab.label }}
                </TabsTrigger>
            </template>
        </TabsList>
        <slot />
    </TabsRoot>
</template>

<style scoped>
.place-tab-list {
    display: flex;
    overflow-x: auto;
    border: 1px solid var(--campaign-border);
    border-radius: 0.4rem;
    background: color-mix(in srgb, var(--campaign-surface) 70%, transparent);
}

.place-tab {
    display: inline-flex;
    flex: 1 0 auto;
    justify-content: center;
    align-items: center;
    gap: 0.35rem;
    padding: 0.55rem 0.75rem;
    border-inline-end: 1px solid var(--campaign-border);
    color: var(--foreground);
    font-weight: 600;
}

.place-tab:last-child {
    border-inline-end: 0;
}

.place-tab:focus-visible {
    outline: 2px solid var(--campaign-accent);
    outline-offset: -2px;
}

.place-tab[data-state='active'] {
    background: var(--campaign-accent);
    box-shadow: inset 0 -2px #dfb360;
    color: #fff8e9;
}
</style>
