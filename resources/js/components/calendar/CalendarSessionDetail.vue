<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CalendarDialog from './CalendarDialog.vue';
import type { CalendarCampaign, CalendarSession } from '@/lib/calendar';
import {
    dateLabel,
    durationLabel,
    sessionName,
    sessionTime,
    sessionTypes,
} from '@/lib/calendar';

defineProps<{
    session: CalendarSession;
    campaign: CalendarCampaign;
    statusLabel: string;
}>();
defineEmits<{ close: []; edit: [] }>();

function meetingLink(location: string | null) {
    if (!location) return null;
    try {
        const url = new URL(location);
        return ['https:', 'http:'].includes(url.protocol) ? url.href : null;
    } catch {
        return null;
    }
}
</script>

<template>
    <CalendarDialog :title="sessionName(session)" @close="$emit('close')">
        <div class="calendar-session-detail">
            <div class="calendar-detail-byline">
                <Link :href="campaign.url">{{ campaign.name }}</Link>
                <span class="calendar-status" :data-status="session.status">{{
                    statusLabel
                }}</span>
            </div>
            <p class="calendar-full-date">{{ dateLabel(session.date) }}</p>
            <p>
                {{ sessionTime(session)
                }}<template v-if="session.duration !== null">
                    ({{ durationLabel(session.duration) }})</template
                >
                · {{ session.timezone ?? 'UTC' }}
            </p>
            <p v-if="session.type">{{ sessionTypes[session.type] }}</p>
            <p v-if="session.participant_count !== null">
                Participants · {{ session.participant_count }}
            </p>
            <p v-if="session.location">
                <a
                    v-if="meetingLink(session.location)"
                    :href="meetingLink(session.location) ?? undefined"
                    target="_blank"
                    rel="noopener noreferrer"
                    >{{ session.location }}</a
                >
                <template v-else>{{ session.location }}</template>
            </p>
            <div v-if="session.description">
                <h3>Description publique</h3>
                <p class="calendar-multiline">{{ session.description }}</p>
            </div>
            <div v-if="session.notes" class="calendar-private-notes">
                <h3>Notes privées du maître de jeu</h3>
                <p class="calendar-multiline">{{ session.notes }}</p>
            </div>
            <div class="calendar-dialog-actions">
                <button
                    v-if="session.can_edit"
                    type="button"
                    class="calendar-button calendar-button-primary"
                    @click="$emit('edit')"
                >
                    Modifier la séance
                </button>
            </div>
        </div>
    </CalendarDialog>
</template>
