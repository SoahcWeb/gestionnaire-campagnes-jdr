<script setup lang="ts">
import IllustratedLink from '@/components/IllustratedLink.vue';
import { calendar } from '@/routes';
import { index } from '@/routes/campaigns';

defineProps<{ campaignListAnchor?: string }>();
</script>

<template>
    <nav class="banner-links">
        <IllustratedLink
            :href="campaignListAnchor ?? index()"
            image="/images/ui/button-my-campaigns.webp"
        >
            Mes campagnes
        </IllustratedLink>
        <IllustratedLink
            :href="calendar()"
            image="/images/ui/button-calendar.webp"
        >
            Calendrier
        </IllustratedLink>
    </nav>
</template>

<style scoped>
.banner-links {
    --banner-links-offset: clamp(0px, 16cqi - 136px, 16px);
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    width: min(100%, 31rem);
    margin-block-start: var(--banner-links-offset);
    margin-inline: auto;
    gap: 16px;
    /* Add the remaining offset only where the parchment has room below. */
    translate: 0 calc(var(--banner-links-offset) / 2);
}

@container (max-width: 480px) {
    .banner-links {
        grid-template-columns: minmax(0, 1fr);
        width: min(90%, 15rem);
        padding-block: 0.75rem 0.5rem;
    }
}
</style>
