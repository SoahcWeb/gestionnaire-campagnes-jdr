<script setup lang="ts">
import IllustratedLink from '@/components/IllustratedLink.vue';
import { calendar } from '@/routes';
import { index } from '@/routes/campaigns';

defineProps<{ campaignCreateAnchor?: string; campaignListAnchor?: string }>();

const emit = defineEmits<{ create: [] }>();
</script>

<template>
    <nav class="banner-links">
        <IllustratedLink
            v-if="campaignCreateAnchor"
            :href="campaignCreateAnchor"
            image="/images/ui/button-create-campaign.webp"
            class="create-campaign-link"
            @click.left.exact="emit('create')"
        >
            Créer une campagne
        </IllustratedLink>
        <IllustratedLink
            v-else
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
    grid-auto-rows: 1fr;
    width: min(100%, 31rem);
    margin-block-start: var(--banner-links-offset);
    margin-inline: auto;
    gap: 16px;
    /* Add the remaining offset only where the parchment has room below. */
    translate: 0 calc(var(--banner-links-offset) / 2);
}

.create-campaign-link {
    --illustrated-link-font-size: clamp(0.7rem, 1.55cqi, 0.85rem);
    position: relative;
    overflow: clip;
    white-space: nowrap;
}

.create-campaign-link :deep(img) {
    /* Match the painted bounds of the calendar frame within the shared row. */
    position: absolute;
    inset-block-start: 50%;
    inset-inline-start: 50%;
    width: 100.5%;
    max-width: none;
    transform: translate(-50%, -49.4%) scaleY(0.964);
}

@container (max-width: 480px) {
    .banner-links {
        grid-template-columns: minmax(0, 1fr);
        width: min(90%, 15rem);
        padding-block: 0.75rem 0.5rem;
    }
}
</style>
