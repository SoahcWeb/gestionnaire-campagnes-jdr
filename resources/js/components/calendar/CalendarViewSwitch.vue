<script setup lang="ts">
import { CalendarDays, List } from '@lucide/vue';

const view = defineModel<'month' | 'timeline'>({ required: true });
</script>

<template>
    <div class="calendar-view-switch" role="group" aria-label="Vue des séances">
        <span>Vue</span>
        <button
            type="button"
            class="calendar-button"
            :aria-pressed="view === 'month'"
            @click="view = 'month'"
        >
            <CalendarDays aria-hidden="true" /> Vue calendrier
        </button>
        <button
            type="button"
            class="calendar-button"
            :aria-pressed="view === 'timeline'"
            @click="view = 'timeline'"
        >
            <List aria-hidden="true" /> Vue chronologie
        </button>
    </div>
</template>
