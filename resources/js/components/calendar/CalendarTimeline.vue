<script setup lang="ts">
import { CalendarDays, Plus } from '@lucide/vue';
import CalendarSessionCard from './CalendarSessionCard.vue';
import type {
    CalendarCampaign,
    CalendarSession,
    SessionFilter,
    SessionStatus,
} from '@/lib/calendar';
import { dateLabel, sessionFilters } from '@/lib/calendar';

defineProps<{
    groups: [string, CalendarSession[]][];
    campaigns: Record<number, CalendarCampaign>;
    statuses: Record<SessionStatus, string>;
    selectedDate: string | null;
    canCreate: boolean;
    hasSessions: boolean;
}>();
const filter = defineModel<SessionFilter>('filter', { required: true });
defineEmits<{ open: [id: number]; create: []; clearDate: [] }>();
</script>

<template>
    <section
        class="calendar-panel calendar-agenda"
        aria-labelledby="calendar-agenda-title"
    >
        <header class="calendar-agenda-heading">
            <h2 id="calendar-agenda-title">
                <span aria-hidden="true">❧</span> Agenda des séances
                <span aria-hidden="true">❧</span>
            </h2>
            <label>
                <span class="sr-only">Filtrer les séances</span>
                <select v-model="filter" class="calendar-button">
                    <option
                        v-for="(label, value) in sessionFilters"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </label>
        </header>
        <button
            v-if="selectedDate"
            type="button"
            class="calendar-button calendar-clear-date"
            @click="$emit('clearDate')"
        >
            Effacer la sélection du {{ dateLabel(selectedDate) }}
        </button>
        <ol v-if="groups.length" class="calendar-timeline">
            <li v-for="[date, sessions] in groups" :key="date">
                <h3 class="calendar-date-ribbon">
                    <CalendarDays aria-hidden="true" /><time :datetime="date">{{
                        dateLabel(date)
                    }}</time>
                </h3>
                <div class="calendar-date-sessions">
                    <CalendarSessionCard
                        v-for="session in sessions"
                        :key="session.id"
                        :session="session"
                        :campaign="campaigns[session.campaign_id]"
                        :status-label="statuses[session.status]"
                        @open="$emit('open', $event)"
                    />
                </div>
            </li>
        </ol>
        <div v-else class="calendar-empty">
            <CalendarDays aria-hidden="true" />
            <p>
                {{
                    hasSessions
                        ? 'Aucune séance pour cette sélection.'
                        : 'Aucune séance à votre agenda.'
                }}
            </p>
            <button
                v-if="canCreate && (!hasSessions || selectedDate)"
                type="button"
                class="calendar-button calendar-button-primary"
                @click="$emit('create')"
            >
                <Plus aria-hidden="true" /> Créer une séance
            </button>
        </div>
    </section>
</template>
