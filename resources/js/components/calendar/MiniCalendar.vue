<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { dateLabel, monthDays, monthLabel, weekdays } from '@/lib/calendar';

const props = defineProps<{
    month: string;
    today: string;
    selectedDate: string | null;
    datesWithSessions: Set<string>;
}>();
defineEmits<{ move: [offset: number]; select: [date: string] }>();
const days = computed(() => monthDays(props.month));
</script>

<template>
    <div class="calendar-month-heading">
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
    </div>
    <div class="calendar-mini-grid">
        <span
            v-for="weekday in weekdays"
            :key="weekday"
            class="calendar-weekday"
            >{{ weekday }}</span
        >
        <button
            v-for="day in days"
            :key="day.date"
            type="button"
            class="calendar-mini-day"
            :class="{ 'calendar-other-month': !day.inMonth }"
            :aria-label="
                dateLabel(day.date) +
                (datesWithSessions.has(day.date) ? ', avec séance' : '')
            "
            :aria-current="day.date === today ? 'date' : undefined"
            :aria-pressed="selectedDate === day.date"
            @click="$emit('select', day.date)"
        >
            {{ day.number }}
            <span
                v-if="datesWithSessions.has(day.date)"
                class="calendar-day-dot"
                aria-hidden="true"
            />
        </button>
    </div>
</template>
