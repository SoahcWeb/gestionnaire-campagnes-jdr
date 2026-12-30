<script setup lang="ts">
import { CalendarDays, Clock, Crown, Ellipsis, Users } from '@lucide/vue';
import type { CalendarCampaign, CalendarSession } from '@/lib/calendar';
import { durationLabel, sessionName, sessionTime } from '@/lib/calendar';

defineProps<{
    session: CalendarSession;
    campaign: CalendarCampaign;
    statusLabel: string;
}>();
defineEmits<{ open: [id: number] }>();
</script>

<template>
    <article class="calendar-session-card">
        <img
            :src="campaign.image"
            alt=""
            width="124"
            height="66"
            loading="lazy"
        />
        <div class="calendar-session-copy">
            <h3>{{ campaign.name }} — {{ sessionName(session) }}</h3>
            <p><Crown aria-hidden="true" /> {{ campaign.name }}</p>
            <p class="calendar-session-meta">
                <span
                    ><Clock aria-hidden="true" /> {{ sessionTime(session)
                    }}<template v-if="session.duration !== null">
                        ({{ durationLabel(session.duration) }})</template
                    ></span
                >
                <span v-if="session.participant_count !== null">
                    <Users aria-hidden="true" /> {{ session.participant_count }}
                    {{ session.participant_count === 1 ? 'joueur' : 'joueurs' }}
                </span>
            </p>
        </div>
        <div class="calendar-session-actions">
            <span class="calendar-status" :data-status="session.status">
                <CalendarDays aria-hidden="true" /> {{ statusLabel }}
            </span>
            <button
                type="button"
                class="calendar-button calendar-icon-button"
                :aria-label="`Consulter ${sessionName(session)} — ${campaign.name}`"
                @click="$emit('open', session.id)"
            >
                <Ellipsis aria-hidden="true" />
            </button>
        </div>
    </article>
</template>
