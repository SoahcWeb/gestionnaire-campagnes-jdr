<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { campaignEntryUrl } from '@/lib/campaignNavigation';
import type { CampaignQuestPreview } from '@/types/campaign';

defineProps<{
    campaignId: number;
    quests: CampaignQuestPreview[];
    defaultImage: string;
}>();
</script>

<template>
    <ul class="campaign-quest-strip" aria-label="Quêtes de la campagne">
        <li
            v-for="quest in quests"
            :id="`quest-${quest.id}`"
            :key="quest.id"
            tabindex="-1"
            class="campaign-quest-tile scroll-mt-4"
        >
            <img :src="quest.image_url ?? defaultImage" alt="" loading="lazy" />
            <h3>{{ quest.title }}</h3>
            <span
                class="campaign-badge"
                :data-tone="quest.status === 'proposed' ? 'private' : 'shared'"
            >
                {{ quest.status === 'proposed' ? 'Brouillon' : 'Publiée' }}
            </span>
            <Button as-child variant="outline" size="sm" class="mt-auto">
                <Link
                    :href="campaignEntryUrl('quests', campaignId, quest.id)"
                    :aria-label="`Voir la quête « ${quest.title} »`"
                >
                    Voir la quête
                </Link>
            </Button>
        </li>
    </ul>
</template>
