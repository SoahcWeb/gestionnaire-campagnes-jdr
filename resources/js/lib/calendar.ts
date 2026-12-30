export type SessionStatus =
    | 'planned'
    | 'tentative'
    | 'confirmed'
    | 'completed'
    | 'cancelled'
    | 'postponed';

export type SessionFilter = 'all' | 'upcoming' | 'completed' | 'cancelled';
export type SessionType = 'in_person' | 'online' | 'hybrid';

export type CalendarCampaign = {
    game_type: string | null;
    id: number;
    name: string;
    image: string;
    url: string;
    can_edit: boolean;
};

export type CalendarSession = {
    id: number;
    campaign_id: number;
    title: string | null;
    number: number | null;
    date: string;
    start_time: string;
    end_time: string | null;
    end_date: string | null;
    duration: number | null;
    timezone: string | null;
    status: SessionStatus;
    type: SessionType | null;
    location: string | null;
    description: string | null;
    participant_count: number | null;
    can_edit: boolean;
    notes?: string | null;
};

export const sessionTypes: Record<SessionType, string> = {
    in_person: 'En présentiel',
    online: 'En ligne',
    hybrid: 'Hybride',
};

export const sessionFilters: Record<SessionFilter, string> = {
    all: 'Toutes les séances',
    upcoming: 'À venir',
    completed: 'Terminées',
    cancelled: 'Annulées',
};

export const weekdays = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

const monthFormatter = new Intl.DateTimeFormat('fr-FR', {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});
const dateFormatter = new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'full',
    timeZone: 'UTC',
});

export const monthLabel = (month: string) =>
    monthFormatter.format(new Date(month + '-01T00:00:00Z'));

export const dateLabel = (date: string) =>
    dateFormatter.format(new Date(date + 'T00:00:00Z'));

export function localToday() {
    const now = new Date();
    const localDate = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
    return localDate.toISOString().slice(0, 10);
}

export function changeMonth(month: string, offset: number) {
    const date = new Date(month + '-01T00:00:00Z');
    date.setUTCMonth(date.getUTCMonth() + offset);
    return date.toISOString().slice(0, 7);
}

export function monthDays(month: string) {
    const first = new Date(month + '-01T00:00:00Z');
    const before = (first.getUTCDay() + 6) % 7;
    const daysInMonth = new Date(changeMonth(month, 1) + '-01T00:00:00Z');
    daysInMonth.setUTCDate(0);
    const total = Math.ceil((before + daysInMonth.getUTCDate()) / 7) * 7;

    return Array.from({ length: total }, (_, index) => {
        const day = new Date(first);
        day.setUTCDate(1 - before + index);
        const date = day.toISOString().slice(0, 10);
        return {
            date,
            number: day.getUTCDate(),
            inMonth: date.startsWith(month),
        };
    });
}

export function matchesFilter(
    session: CalendarSession,
    filter: SessionFilter,
    today: string,
) {
    if (filter === 'all') return true;
    if (filter === 'upcoming') {
        return (
            session.date >= today &&
            (['planned', 'tentative', 'confirmed'] as SessionStatus[]).includes(
                session.status,
            )
        );
    }
    return session.status === filter;
}

export function sessionName(session: CalendarSession) {
    const number =
        session.number === null
            ? 'Séance'
            : `Séance ${String(session.number).padStart(2, '0')}`;
    return session.title
        ? session.number === null
            ? session.title
            : `${number} · ${session.title}`
        : number;
}

export function timeLabel(time: string) {
    return time.replace(':', ' h ');
}

export function sessionTime(
    session: Pick<
        CalendarSession,
        'date' | 'start_time' | 'end_time' | 'end_date'
    >,
) {
    const start = timeLabel(session.start_time);
    if (!session.end_time) return start;
    const end = timeLabel(session.end_time);
    const overnight = session.end_date !== session.date ? ' (+1 j)' : '';
    return `${start} – ${end}${overnight}`;
}

export function durationLabel(minutes: number) {
    const hours = Math.floor(minutes / 60);
    const remaining = minutes % 60;
    if (!hours) return `${remaining} min`;
    return remaining
        ? `${hours} h ${String(remaining).padStart(2, '0')}`
        : `${hours} h`;
}
