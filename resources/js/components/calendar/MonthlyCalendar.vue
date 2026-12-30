<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import type {
    CalendarCampaign,
    CalendarSession,
    SessionStatus,
} from '@/lib/calendar';
import {
    dateLabel,
    monthDays,
    monthLabel,
    sessionName,
    timeLabel,
    weekdays,
} from '@/lib/calendar';

const props = defineProps<{
    month: string;
    today: string;
    selectedDate: string | null;
    groups: Map<string, CalendarSession[]>;
    campaigns: Record<number, CalendarCampaign>;
    statuses: Record<SessionStatus, string>;
    canCreate: boolean;
}>();
defineEmits<{
    move: [offset: number];
    today: [];
    select: [date: string];
    open: [id: number];
}>();
const days = computed(() => monthDays(props.month));
</script>

<template>
    <section
        class="calendar-panel calendar-monthly"
        aria-label="Calendrier mensuel"
    >
        <header class="calendar-month-heading">
            <button
                type="button"
                class="calendar-button calendar-icon-button"
                aria-label="Mois précédent"
                @click="$emit('move', -1)"
            >
                <ChevronLeft aria-hidden="true" />
            </button>
            <h2 aria-live="polite">{{ monthLabel(month) }}</h2>
            <button
                type="button"
                class="calendar-button calendar-icon-button"
                aria-label="Mois suivant"
                @click="$emit('move', 1)"
            >
                <ChevronRight aria-hidden="true" />
            </button>
            <button
                type="button"
                class="calendar-button calendar-today"
                @click="$emit('today')"
            >
                Aujourd’hui
            </button>
        </header>
        <div class="calendar-month-grid">
            <span
                v-for="weekday in weekdays"
                :key="weekday"
                class="calendar-weekday"
                >{{ weekday }}</span
            >
            <div
                v-for="day in days"
                :key="day.date"
                class="calendar-month-cell"
                :class="{
                    'calendar-other-month': !day.inMonth,
                    'calendar-cell-selected': selectedDate === day.date,
                }"
            >
                <button
                    type="button"
                    class="calendar-month-day"
                    :aria-label="
                        dateLabel(day.date) +
                        (canCreate && !groups.has(day.date)
                            ? ', créer une séance'
                            : '')
                    "
                    :aria-current="day.date === today ? 'date' : undefined"
                    :aria-pressed="selectedDate === day.date"
                    @click="$emit('select', day.date)"
                >
                    {{ day.number }}
                </button>
                <button
                    v-for="session in groups.get(day.date)"
                    :key="session.id"
                    type="button"
                    class="calendar-month-session calendar-status"
                    :data-status="session.status"
                    :title="`${timeLabel(session.start_time)} · ${campaigns[session.campaign_id].name} — ${sessionName(session)} · ${statuses[session.status]}`"
                    @click="$emit('open', session.id)"
                >
                    <span class="calendar-status-dot" aria-hidden="true" />
                    <time>{{ timeLabel(session.start_time) }}</time>
                    <span class="calendar-month-session-name">{{
                        campaigns[session.campaign_id].name
                    }}</span>
                    <span class="sr-only"
                        >{{ sessionName(session) }} ·
                        {{ statuses[session.status] }}</span
                    >
                </button>
            </div>
        </div>
    </section>
</template>
