<script setup lang="ts">
import ChroniclesTab from '@/components/ChroniclesTab.vue';

type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
    illustrated?: boolean;
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-8 space-y-0.5'">
        <ChroniclesTab v-if="illustrated" :description="description">
            {{ title }}
        </ChroniclesTab>
        <h2
            v-else
            :class="
                variant === 'small'
                    ? 'mb-0.5 text-base font-medium'
                    : 'text-xl font-semibold tracking-tight'
            "
        >
            {{ title }}
        </h2>
        <p
            v-if="description && !illustrated"
            class="text-sm text-muted-foreground"
        >
            {{ description }}
        </p>
    </header>
</template>
