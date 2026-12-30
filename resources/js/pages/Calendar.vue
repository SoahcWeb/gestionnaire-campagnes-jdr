<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { useStorage } from '@vueuse/core';
import { History, Plus } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import CalendarSessionDetail from '@/components/calendar/CalendarSessionDetail.vue';
import CalendarSessionForm from '@/components/calendar/CalendarSessionForm.vue';
import CalendarTimeline from '@/components/calendar/CalendarTimeline.vue';
import CalendarViewSwitch from '@/components/calendar/CalendarViewSwitch.vue';
import MiniCalendar from '@/components/calendar/MiniCalendar.vue';
import MonthlyCalendar from '@/components/calendar/MonthlyCalendar.vue';
import PageBanner from '@/components/PageBanner.vue';
import WorkspaceBackground from '@/components/WorkspaceBackground.vue';
import type {
    CalendarCampaign,
    CalendarSession,
    SessionFilter,
    SessionStatus,
} from '@/lib/calendar';
import { changeMonth, localToday, matchesFilter } from '@/lib/calendar';
import '../../css/calendar.css';

const props = defineProps<{
    campaigns: CalendarCampaign[];
    sessions: CalendarSession[];
    statuses: Record<SessionStatus, string>;
    timezones: string[];
    initialCampaign: number | null;
    initialSession: number | null;
    openCreate: boolean;
}>();

const title = 'Calendrier des aventures';
const subtitle =
    'Organisez vos prochaines séances et gardez le fil de vos rendez-vous.';
const view = useStorage<'month' | 'timeline'>(
    `chroniques.calendar.view.${usePage().props.auth.user.id}`,
    'timeline',
    undefined,
    { initOnMounted: true },
);
const today = ref(localToday());
const month = ref(today.value.slice(0, 7));
const selectedDate = ref<string | null>(null);
const filter = ref<SessionFilter>('all');
const detailId = ref<number | null>(null);
const editingId = ref<number | null>(null);
const formOpen = ref(false);
const formDate = ref(today.value);

const campaigns = computed(() =>
    Object.fromEntries(
        props.campaigns.map((campaign) => [campaign.id, campaign]),
    ),
);
const editable = computed(() =>
    props.campaigns.filter((campaign) => campaign.can_edit),
);
const detail = computed(() =>
    props.sessions.find((session) => session.id === detailId.value),
);
const editing = computed(() =>
    props.sessions.find(
        (session) => session.id === editingId.value && session.can_edit,
    ),
);

const groups = computed(() => {
    const dates = new Map<string, CalendarSession[]>();
    for (const session of props.sessions) {
        const group = dates.get(session.date);
        if (group) group.push(session);
        else dates.set(session.date, [session]);
    }
    for (const group of dates.values()) {
        group.sort((a, b) => a.start_time.localeCompare(b.start_time));
    }
    return dates;
});
const datesWithSessions = computed(() => new Set(groups.value.keys()));
const agenda = computed<[string, CalendarSession[]][]>(() => {
    const dates: [string, CalendarSession[]][] = [];
    for (const [date, sessions] of groups.value) {
        if (selectedDate.value && date !== selectedDate.value) continue;
        const matching = sessions.filter((session) =>
            matchesFilter(session, filter.value, today.value),
        );
        if (matching.length) dates.push([date, matching]);
    }
    const direction = filter.value === 'completed' ? -1 : 1;
    return dates.sort(([a], [b]) => direction * a.localeCompare(b));
});

function moveMonth(offset: number) {
    month.value = changeMonth(month.value, offset);
    selectedDate.value = null;
}

function goToToday() {
    today.value = localToday();
    month.value = today.value.slice(0, 7);
    selectedDate.value = today.value;
}

function selectDate(date: string, fromMonth = false) {
    selectedDate.value = date;
    month.value = date.slice(0, 7);
    if (fromMonth && !groups.value.has(date)) create(date);
}

function showHistory() {
    selectedDate.value = null;
    filter.value = 'completed';
}

function create(date = selectedDate.value ?? today.value) {
    if (!editable.value.length) return;
    editingId.value = null;
    formDate.value = date;
    formOpen.value = true;
}

function edit() {
    if (!detail.value?.can_edit) return;
    editingId.value = detail.value.id;
    formOpen.value = true;
}

function showSession(id: number, navigate = false) {
    const session = props.sessions.find((session) => session.id === id);
    if (!session) return;
    if (navigate) {
        filter.value = 'all';
        selectDate(session.date);
    }
    detailId.value = id;
}

function closeDetail() {
    detailId.value = null;
    const url = new URL(window.location.href);
    if (url.searchParams.has('session')) {
        url.searchParams.delete('session');
        router.replace({
            url: url.pathname + url.search,
            props: (current) => ({ ...current, initialSession: null }),
            preserveScroll: true,
            preserveState: true,
        });
    }
}

function closeForm() {
    formOpen.value = false;
    editingId.value = null;
    const url = new URL(window.location.href);
    if (url.searchParams.has('create')) {
        url.searchParams.delete('create');
        url.searchParams.delete('campaign');
        router.replace({
            url: url.pathname + url.search,
            props: (current) => ({ ...current, openCreate: false }),
            preserveScroll: true,
            preserveState: true,
        });
    }
}

function saved() {
    closeForm();
    if (props.initialSession) showSession(props.initialSession, true);
}

onMounted(() => {
    today.value = localToday();
    month.value = today.value.slice(0, 7);
    if (props.initialSession) showSession(props.initialSession, true);
    else if (props.openCreate && props.initialCampaign) create();
});
</script>

<template>
    <Head :title="title" />
    <div
        class="chronicles chronicles-workspace illustrated-workspace calendar-workspace"
    >
        <WorkspaceBackground
            image="/images/calendar/calendrier-background.png"
        />
        <PageBanner :title="title" :subtitle="subtitle" />
        <div class="calendar-content">
            <CalendarViewSwitch v-model="view" />
            <div v-if="view === 'timeline'" class="calendar-columns">
                <CalendarTimeline
                    v-model:filter="filter"
                    :groups="agenda"
                    :campaigns="campaigns"
                    :statuses="statuses"
                    :can-create="!!editable.length"
                    :has-sessions="!!sessions.length"
                    :selected-date="selectedDate"
                    @clear-date="selectedDate = null"
                    @create="create()"
                    @open="showSession"
                />
                <aside
                    class="calendar-panel calendar-sidebar"
                    aria-label="Navigation dans l’agenda"
                >
                    <MiniCalendar
                        :month="month"
                        :today="today"
                        :selected-date="selectedDate"
                        :dates-with-sessions="datesWithSessions"
                        @move="moveMonth"
                        @select="selectDate"
                    />
                    <button
                        v-if="editable.length"
                        type="button"
                        class="calendar-button calendar-button-primary"
                        @click="create()"
                    >
                        <Plus aria-hidden="true" /> Créer une séance
                    </button>
                    <button
                        type="button"
                        class="calendar-button"
                        :aria-pressed="filter === 'completed'"
                        @click="showHistory"
                    >
                        <History aria-hidden="true" /> Historique des séances
                    </button>
                </aside>
            </div>
            <template v-else>
                <MonthlyCalendar
                    :month="month"
                    :today="today"
                    :selected-date="selectedDate"
                    :groups="groups"
                    :campaigns="campaigns"
                    :statuses="statuses"
                    :can-create="!!editable.length"
                    @move="moveMonth"
                    @today="goToToday"
                    @select="selectDate($event, true)"
                    @open="showSession"
                />
                <div class="calendar-month-actions">
                    <button
                        v-if="editable.length"
                        type="button"
                        class="calendar-button calendar-button-primary"
                        @click="create()"
                    >
                        <Plus aria-hidden="true" /> Créer une séance
                    </button>
                    <p v-if="!sessions.length">Aucune séance à votre agenda.</p>
                </div>
            </template>
        </div>
        <CalendarSessionForm
            v-if="formOpen"
            :campaigns="editable"
            :statuses="statuses"
            :timezones="timezones"
            :session="editing"
            :campaign-id="initialCampaign"
            :from-campaign="!editing && openCreate && initialCampaign !== null"
            :date="formDate"
            @close="closeForm"
            @saved="saved"
        />
        <CalendarSessionDetail
            v-else-if="detail"
            :session="detail"
            :campaign="campaigns[detail.campaign_id]"
            :status-label="statuses[detail.status]"
            @close="closeDetail"
            @edit="edit"
        />
    </div>
</template>
