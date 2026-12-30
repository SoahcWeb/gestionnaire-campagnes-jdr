<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, ChevronDown, Clock, MapPin, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import CampaignNoteForm from '@/components/CampaignNoteForm.vue';
import { dateLabel, sessionTime, sessionTypes } from '@/lib/calendar';
import type { CampaignTimelineSession } from '@/types/campaign';

const props = defineProps<{
    sessions: CampaignTimelineSession[];
    nextSessionId: number | null;
    panelFrame?: string;
    createUrl?: string;
    noteAction?: string;
}>();

const nextSession = computed(() =>
    props.sessions.find((session) => session.id === props.nextSessionId),
);
const noteSession = ref<number | null>(null);
</script>

<template>
    <section
        class="campaign-panel chronicles-card session-timeline"
        :style="{ borderImageSource: panelFrame }"
        aria-labelledby="session-timeline-title"
    >
        <h2 id="session-timeline-title">
            <CalendarDays aria-hidden="true" />
            Chronologie des séances
        </h2>
        <div class="chronicles-ornament" aria-hidden="true">✦</div>

        <div class="session-columns">
            <div class="session-history">
                <p v-if="!sessions.length" class="campaign-empty">
                    Aucune séance pour le moment
                </p>
                <ol v-else class="session-track" role="list">
                    <li
                        v-for="session in sessions"
                        :key="session.id"
                        class="session-step"
                        :class="{
                            'session-step--next': session.id === nextSessionId,
                        }"
                    >
                        <span class="session-marker" aria-hidden="true">✦</span>
                        <article class="session-card">
                            <header class="session-heading">
                                <h3>
                                    <span v-if="session.number"
                                        >Séance {{ session.number }}</span
                                    >
                                    <span v-if="session.title">{{
                                        session.title
                                    }}</span>
                                </h3>
                                <span
                                    class="session-status"
                                    :data-status="session.status"
                                    >{{ session.status_label }}</span
                                >
                            </header>
                            <p
                                v-if="session.id === nextSessionId"
                                class="session-next-label"
                            >
                                Prochaine séance
                            </p>
                            <p class="session-meta">
                                <time :datetime="session.date">{{
                                    dateLabel(session.date)
                                }}</time>
                                <span
                                    ><Clock aria-hidden="true" />
                                    {{ sessionTime(session) }}</span
                                >
                            </p>
                            <p
                                v-if="session.description"
                                class="whitespace-pre-wrap"
                            >
                                {{ session.description }}
                            </p>
                            <details
                                v-if="
                                    session.notes.length ||
                                    session.private_notes
                                "
                                class="session-notes"
                            >
                                <summary>
                                    Voir les notes de séance
                                    <ChevronDown aria-hidden="true" />
                                </summary>
                                <div
                                    v-for="note in session.notes"
                                    :key="note.id"
                                    class="session-note"
                                >
                                    <p
                                        v-if="note.public_text"
                                        class="whitespace-pre-wrap"
                                    >
                                        {{ note.public_text }}
                                    </p>
                                    <div
                                        v-if="note.private_text"
                                        class="session-private"
                                    >
                                        <strong
                                            >Note privée du maître de
                                            jeu</strong
                                        >
                                        <p class="whitespace-pre-wrap">
                                            {{ note.private_text }}
                                        </p>
                                    </div>
                                </div>
                                <div
                                    v-if="session.private_notes"
                                    class="session-private"
                                >
                                    <strong
                                        >Notes de séance du maître de
                                        jeu</strong
                                    >
                                    <p class="whitespace-pre-wrap">
                                        {{ session.private_notes }}
                                    </p>
                                </div>
                                <ul
                                    v-if="session.places.length"
                                    aria-label="Lieux associés"
                                >
                                    <li
                                        v-for="place in session.places"
                                        :key="place.id"
                                    >
                                        <Link
                                            :href="place.url"
                                            class="campaign-panel-action"
                                        >
                                            <MapPin aria-hidden="true" />
                                            {{ place.name }}
                                        </Link>
                                    </li>
                                </ul>
                            </details>
                            <p v-else class="session-no-note">
                                Aucune note pour cette séance
                            </p>
                            <div v-if="noteAction">
                                <button
                                    type="button"
                                    class="campaign-panel-action"
                                    :aria-expanded="noteSession === session.id"
                                    @click="
                                        noteSession =
                                            noteSession === session.id
                                                ? null
                                                : session.id
                                    "
                                >
                                    <Plus aria-hidden="true" />
                                    {{
                                        noteSession === session.id
                                            ? 'Fermer le formulaire de note'
                                            : 'Ajouter une note'
                                    }}
                                </button>
                                <CampaignNoteForm
                                    v-if="noteSession === session.id"
                                    :key="session.id"
                                    :action="noteAction"
                                    :session-id="session.id"
                                    class="session-note-form"
                                />
                            </div>
                        </article>
                    </li>
                </ol>
            </div>

            <div class="session-divider" aria-hidden="true"><span>✦</span></div>

            <aside
                class="session-upcoming"
                aria-labelledby="session-upcoming-title"
            >
                <h3 id="session-upcoming-title">Prochaine séance</h3>
                <div v-if="nextSession" class="session-card session-preview">
                    <h4>
                        <span v-if="nextSession.number"
                            >Séance {{ nextSession.number }}</span
                        >
                        <span v-if="nextSession.title">{{
                            nextSession.title
                        }}</span>
                    </h4>
                    <time :datetime="nextSession.date">{{
                        dateLabel(nextSession.date)
                    }}</time>
                    <p class="session-meta">
                        <span
                            ><Clock aria-hidden="true" />
                            {{ sessionTime(nextSession) }}</span
                        >
                    </p>
                    <span
                        class="session-status"
                        :data-status="nextSession.status"
                        >{{ nextSession.status_label }}</span
                    >
                    <p v-if="nextSession.type">
                        {{ sessionTypes[nextSession.type] }}
                    </p>
                    <p v-if="nextSession.location" class="session-meta">
                        <span
                            ><MapPin aria-hidden="true" />
                            {{ nextSession.location }}</span
                        >
                    </p>
                    <Link :href="nextSession.url" class="campaign-panel-action"
                        >Voir la séance</Link
                    >
                </div>
                <p v-else class="campaign-empty">
                    Pas encore de séance programmée
                </p>
                <Link
                    v-if="createUrl"
                    :href="createUrl"
                    class="campaign-panel-action session-create"
                >
                    <Plus aria-hidden="true" /> Créer une séance
                </Link>
            </aside>
        </div>
    </section>
</template>

<style scoped>
.session-timeline {
    min-width: 0;
    container-type: inline-size;
    --session-metal: var(--campaign-border);
}

[data-campaign-theme='vampire'] .session-timeline {
    --session-metal: #a47a39;
}

.session-timeline > h2,
.session-meta,
.session-meta span,
.session-notes summary {
    display: flex;
    align-items: center;
    gap: 0.45rem;
}

.session-timeline svg {
    width: 1em;
    height: 1em;
    flex: none;
}

.session-columns {
    display: grid;
    grid-template-columns: minmax(0, 2fr) auto minmax(0, 1fr);
    gap: clamp(0.65rem, 2cqi, 1.4rem);
}

.session-history,
.session-upcoming {
    min-width: 0;
}

.session-divider {
    display: grid;
    grid-template-rows: 1fr auto 1fr;
    justify-items: center;
    color: var(--campaign-accent);
}

.session-divider::before,
.session-divider::after {
    height: 100%;
    border-inline-start: 3px double var(--session-metal);
    content: '';
}

.session-track {
    position: relative;
    display: grid;
    gap: 0.65rem;
    padding-inline-start: 1.85rem;
}

.session-track::before {
    position: absolute;
    inset: 0.95rem auto 0.95rem 0.55rem;
    border-inline-start: 3px double var(--session-metal);
    content: '';
}

.session-step {
    position: relative;
    min-width: 0;
}

.session-marker {
    position: absolute;
    inset: 0.65rem auto auto -1.85rem;
    display: grid;
    place-items: center;
    width: 1.3rem;
    height: 1.3rem;
    border: 1px solid var(--session-metal);
    border-radius: 50%;
    background: var(--campaign-surface);
    color: var(--campaign-accent);
    line-height: 1;
}

.session-card {
    display: grid;
    gap: 0.4rem;
    padding: 0.7rem;
    border: 1px solid var(--session-metal);
    border-radius: 0.5rem;
    background: var(--campaign-surface);
    overflow-wrap: anywhere;
}

.session-step--next .session-card {
    border-color: var(--campaign-accent);
    box-shadow: inset 0 0 0 1px var(--campaign-accent);
}

.session-step--next .session-marker,
.session-create {
    background: var(--campaign-accent);
    color: white;
}

.session-heading {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: start;
    gap: 0.3rem;
}

.session-heading h3,
.session-preview h4 {
    display: grid;
    gap: 0.15rem;
    color: var(--campaign-accent);
    font-weight: 700;
}

.session-status {
    width: fit-content;
    padding: 0.12rem 0.55rem;
    border: 1px solid var(--session-metal);
    border-radius: 1rem;
    font-size: 0.75rem;
    font-weight: 700;
}

.session-status[data-status='cancelled'] {
    border-style: dashed;
}

.session-next-label,
.session-meta,
.session-notes,
.session-no-note,
.session-private {
    font-size: 0.875rem;
}

.session-meta {
    flex-wrap: wrap;
}

.session-meta > span {
    min-width: 0;
}

.session-next-label {
    color: var(--campaign-accent);
    font-weight: 700;
}

.session-card time {
    display: inline-block;
}

.session-card time::first-letter {
    text-transform: uppercase;
}

.session-notes summary {
    width: fit-content;
    color: var(--campaign-accent);
    cursor: pointer;
    text-decoration: underline;
}

.session-notes summary::-webkit-details-marker {
    display: none;
}

.session-notes[open] summary svg {
    transform: rotate(180deg);
}

.session-note,
.session-private,
.session-note-form {
    margin-block-start: 0.45rem;
}

.session-private {
    padding-inline-start: 0.5rem;
    border-inline-start: 2px solid var(--campaign-accent);
}

.session-upcoming {
    display: grid;
    align-content: start;
    gap: 0.65rem;
}

.session-upcoming h3 {
    color: var(--campaign-accent);
    font-size: 1.1rem;
}

.session-upcoming .campaign-panel-action,
.session-card .campaign-panel-action {
    justify-self: start;
    max-width: 100%;
    white-space: normal;
}

@container (width < 38rem) {
    .session-columns {
        grid-template-columns: minmax(0, 1fr);
    }

    .session-divider {
        grid-template: auto / 1fr auto 1fr;
        align-items: center;
    }

    .session-divider::before,
    .session-divider::after {
        width: 100%;
        height: auto;
        border: 0;
        border-block-start: 3px double var(--session-metal);
    }
}
</style>
