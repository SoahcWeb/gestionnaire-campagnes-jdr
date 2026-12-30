<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/CalendarController';
import CalendarDialog from './CalendarDialog.vue';
import type {
    CalendarCampaign,
    CalendarSession,
    SessionStatus,
    SessionType,
} from '@/lib/calendar';
import { sessionTypes } from '@/lib/calendar';

const props = defineProps<{
    campaigns: CalendarCampaign[];
    statuses: Record<SessionStatus, string>;
    timezones: string[];
    session?: CalendarSession;
    campaignId: number | null;
    date: string;
    fromCampaign?: boolean;
}>();
const emit = defineEmits<{ close: []; saved: [] }>();
const session = props.session;
const browserTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
const form = useForm({
    campaign_id:
        session?.campaign_id ??
        props.campaignId ??
        props.campaigns[0]?.id ??
        '',
    title: session?.title ?? '',
    number: session?.number ?? '',
    date: session?.date ?? props.date,
    start_time: session?.start_time ?? '',
    end_time: session?.end_time ?? '',
    timezone:
        session?.timezone ??
        (session
            ? 'UTC'
            : props.timezones.includes(browserTimezone)
              ? browserTimezone
              : 'UTC'),
    status: session?.status ?? ('planned' as SessionStatus),
    type: (session?.type ?? '') as SessionType | '',
    location: session?.location ?? '',
    description: session?.description ?? '',
    notes: session?.notes ?? '',
    participant_count: session?.participant_count ?? '',
});

const gameType = computed(
    () =>
        props.campaigns.find((campaign) => campaign.id === form.campaign_id)
            ?.game_type,
);

const fieldLabels: Record<keyof ReturnType<typeof form.data>, string> = {
    campaign_id: 'Campagne',
    title: 'Titre de la séance',
    number: 'Numéro de séance',
    date: 'Date',
    start_time: 'Heure de début',
    end_time: 'Heure de fin',
    timezone: 'Fuseau horaire',
    status: 'Statut',
    type: 'Type de séance',
    location: 'Lieu ou lien de connexion',
    description: 'Description publique',
    notes: 'Notes privées du maître de jeu',
    participant_count: 'Nombre de participants',
};

function save() {
    form.transform((data) => ({
        ...data,
        return_to_campaign: props.fromCampaign === true,
    }));
    form.submit(session ? update(session.id) : store(), {
        preserveScroll: true,
        onSuccess: () => emit('saved'),
    });
}
</script>

<template>
    <CalendarDialog
        :title="session ? 'Modifier la séance' : 'Créer une séance'"
        @close="$emit('close')"
    >
        <form class="calendar-form" @submit.prevent="save">
            <label class="calendar-form-wide"
                >Campagne
                <select
                    v-model="form.campaign_id"
                    required
                    :disabled="!!session || fromCampaign"
                >
                    <option
                        v-for="campaign in campaigns"
                        :key="campaign.id"
                        :value="campaign.id"
                    >
                        {{ campaign.name }}
                    </option>
                </select>
            </label>
            <p v-if="gameType" class="calendar-form-wide">
                Système de jeu · {{ gameType }}
            </p>
            <label
                >Titre de la séance
                <input v-model="form.title" maxlength="255" />
            </label>
            <label
                >Numéro de séance
                <input
                    v-model="form.number"
                    type="number"
                    min="1"
                    max="999999"
                />
            </label>
            <label
                >Date
                <input v-model="form.date" type="date" required />
            </label>
            <label
                >Fuseau horaire
                <input
                    v-model="form.timezone"
                    list="calendar-timezones"
                    required
                    autocomplete="off"
                />
                <datalist id="calendar-timezones">
                    <option
                        v-for="timezone in timezones"
                        :key="timezone"
                        :value="timezone"
                    />
                </datalist>
            </label>
            <label
                >Heure de début
                <input v-model="form.start_time" type="time" required />
            </label>
            <label
                >Heure de fin
                <input v-model="form.end_time" type="time" />
                <small
                    v-if="
                        form.end_time &&
                        form.start_time &&
                        form.end_time < form.start_time
                    "
                    >Fin le lendemain</small
                >
            </label>
            <label
                >Statut
                <select v-model="form.status" required>
                    <option
                        v-for="(label, value) in statuses"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </label>
            <label
                >Type de séance
                <select v-model="form.type">
                    <option value="">Non renseigné</option>
                    <option
                        v-for="(label, value) in sessionTypes"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </label>
            <label
                >Lieu ou lien de connexion
                <input v-model="form.location" maxlength="500" />
            </label>
            <label
                >Nombre de participants
                <input
                    v-model="form.participant_count"
                    type="number"
                    min="0"
                    max="999"
                />
            </label>
            <label class="calendar-form-wide"
                >Description publique
                <textarea
                    v-model="form.description"
                    rows="3"
                    maxlength="20000"
                />
            </label>
            <label class="calendar-form-wide"
                >Notes privées du maître de jeu
                <textarea v-model="form.notes" rows="3" maxlength="20000" />
            </label>
            <ul
                v-if="form.hasErrors"
                class="calendar-form-wide calendar-form-errors"
                role="alert"
            >
                <li v-for="(message, field) in form.errors" :key="field">
                    <strong>{{ fieldLabels[field] }}</strong> · {{ message }}
                </li>
            </ul>
            <div class="calendar-form-wide calendar-dialog-actions">
                <button
                    type="button"
                    class="calendar-button"
                    @click="$emit('close')"
                >
                    Annuler
                </button>
                <button
                    type="submit"
                    class="calendar-button calendar-button-primary"
                    :disabled="form.processing"
                >
                    {{
                        form.processing
                            ? 'Enregistrement…'
                            : 'Enregistrer la séance'
                    }}
                </button>
            </div>
        </form>
    </CalendarDialog>
</template>
