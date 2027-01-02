<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import AdminAiEconomics from '@/components/AdminAiEconomics.vue';
import AdminPagination from '@/components/AdminPagination.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { aiDemo, index } from '@/routes/administration';
import { aiPlan } from '@/routes/administration/users';

type Amount = string | number | null;
type Aggregate = {
    calls: number;
    known_cost: Amount;
    unknown_costs: number;
    input_tokens: Amount;
    output_tokens: Amount;
    unknown_input_tokens: number;
    unknown_output_tokens: number;
    succeeded: number;
    failed: number;
    reconciled: number;
    pending: number;
};
type Page<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
type Call = {
    id: number;
    started_at: string;
    dispatched_at: string | null;
    reconciliation: 'keep' | 'refund' | null;
    user_name: string | null;
    campaign_id: number | null;
    kind: string;
    provider: string;
    upstream_provider: string | null;
    model: string;
    input_tokens: Amount;
    output_tokens: Amount;
    cost: Amount;
    currency: string;
    duration_ms: number | null;
    status: 'pending' | 'succeeded' | 'failed' | 'reconciled';
    error_category: string | null;
    credits: number;
};
type CreditUser = {
    id: number;
    name: string;
    email: string;
    ai_plan: string;
    used: number;
};
type PlanChange = {
    id: number;
    from_plan: string;
    to_plan: string;
    changed_at: string;
    administrator: string | null;
    recipient: string | null;
};

defineProps<{
    usersCount: number;
    administratorsCount: number;
    campaignsCount: number;
    demo: { scenario: string | null } | null;
    economics: InstanceType<typeof AdminAiEconomics>['$props']['report'];
    filters: { from: string; to: string; model: string | null };
    models: string[];
    totals: Aggregate;
    byDay: Page<Aggregate & { day: string }>;
    byUser: Page<Aggregate & { user_id: number | null; name: string | null }>;
    history: Page<Call>;
    creditMonth: string;
    quotas: Record<string, number>;
    creditUsers: Page<CreditUser>;
    planChanges: Page<PlanChange>;
}>();

const integers = new Intl.NumberFormat('fr-BE');
const dollars = new Intl.NumberFormat('fr-BE', { maximumFractionDigits: 12 });
const dateTime = new Intl.DateTimeFormat('fr-BE', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    timeZone: 'UTC',
});
const kinds: Record<string, string> = {
    campaign: 'Campagne',
    place: 'Lieu',
    quest: 'Quête',
    characters: 'PNJ',
    character_game_sheet: 'Fiche de jeu',
    image_campaign: 'Image de campagne',
    image_quest: 'Image de quête',
    image_place: 'Image de lieu',
};
const errors: Record<string, string> = {
    content_rejected: 'Contenu refusé',
    connection_or_timeout: 'Connexion ou délai',
    timeout: 'Délai dépassé',
    provider_credit: 'Crédit fournisseur',
    provider_rate_limit: 'Limite fournisseur',
    provider_unavailable: 'Fournisseur indisponible',
    provider_error: 'Erreur fournisseur',
    invalid_response: 'Réponse inexploitable',
    request_error: 'Erreur de requête',
    interrupted_before_dispatch: 'Interrompu avant l’envoi',
    interrupted_after_dispatch: 'Réconcilié après interruption',
};
const statuses = {
    pending: 'En cours',
    succeeded: 'Réussi',
    failed: 'Échoué',
    reconciled: 'Réconcilié',
};
const planNames: Record<string, string> = {
    bronze: 'Bronze',
    argent: 'Argent',
    or: 'Or',
};

function amount(value: Amount) {
    return value === null ? 'Indisponible' : integers.format(Number(value));
}

function cost(value: Amount, currency = 'USD') {
    return value === null
        ? 'Indisponible'
        : `${dollars.format(Number(value))} ${currency}`;
}

function timestamp(value: string) {
    return dateTime.format(new Date(value.replace(' ', 'T') + 'Z'));
}
</script>

<template>
    <Head title="Administration" />
    <section class="chronicles-workspace grid min-w-0 gap-6 p-4 sm:p-6">
        <Heading title="Administration" />
        <dl class="grid gap-4 sm:grid-cols-3">
            <div
                class="rounded-lg border border-border bg-card p-4 text-card-foreground"
            >
                <dt>Comptes</dt>
                <dd class="text-2xl font-bold">{{ usersCount }}</dd>
            </div>
            <div
                class="rounded-lg border border-border bg-card p-4 text-card-foreground"
            >
                <dt>Administrateurs</dt>
                <dd class="text-2xl font-bold">{{ administratorsCount }}</dd>
            </div>
            <div
                class="rounded-lg border border-border bg-card p-4 text-card-foreground"
            >
                <dt>Campagnes</dt>
                <dd class="text-2xl font-bold">{{ campaignsCount }}</dd>
            </div>
        </dl>

        <section
            v-if="demo"
            class="grid gap-3 rounded-lg border border-border bg-card p-4 text-card-foreground"
            aria-labelledby="demo-heading"
        >
            <h2 id="demo-heading" class="text-xl font-semibold">
                Simulation des erreurs IA
            </h2>
            <p class="text-sm">
                Le scénario reste actif pour cette session. Les générations de
                démonstration sont gratuites et OpenRouter est désactivé dans
                cet environnement.
            </p>
            <Form
                :action="aiDemo.url()"
                method="put"
                class="flex flex-wrap items-end gap-3"
                :options="{ preserveScroll: true }"
                v-slot="{ errors: demoErrors, processing }"
            >
                <label class="grid gap-1">
                    Scénario
                    <select
                        name="scenario"
                        :value="demo.scenario ?? ''"
                        class="rounded border p-2"
                    >
                        <option value="">Aucun scénario</option>
                        <option value="timeout">Délai dépassé</option>
                        <option value="unavailable">
                            Fournisseur indisponible
                        </option>
                        <option value="credits">Crédits épuisés</option>
                        <option value="invalid">Réponse inexploitable</option>
                    </select>
                    <InputError :message="demoErrors.scenario" />
                </label>
                <Button :disabled="processing">Appliquer le scénario</Button>
            </Form>
            <p v-if="demo.scenario" role="status" class="text-sm">
                Simulation active pour les générations de cette session.
            </p>
        </section>

        <section
            class="grid min-w-0 gap-4 rounded-lg border border-border bg-card p-4 text-card-foreground"
            aria-labelledby="usage-heading"
        >
            <h2 id="usage-heading" class="text-xl font-semibold">
                Utilisation de l’IA
            </h2>
            <Form
                :action="index.url()"
                method="get"
                class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4"
                v-slot="{ errors: filterErrors, processing }"
            >
                <label class="grid gap-1">
                    Du (UTC)
                    <input
                        type="date"
                        name="from"
                        :value="filters.from"
                        class="min-w-0 rounded border p-2"
                    />
                    <InputError :message="filterErrors.from" />
                </label>
                <label class="grid gap-1">
                    Au (UTC)
                    <input
                        type="date"
                        name="to"
                        :value="filters.to"
                        class="min-w-0 rounded border p-2"
                    />
                    <InputError :message="filterErrors.to" />
                </label>
                <label class="grid min-w-0 gap-1">
                    Modèle
                    <select
                        name="model"
                        class="min-w-0 rounded border p-2"
                        :value="filters.model ?? ''"
                    >
                        <option value="">Tous les modèles</option>
                        <option
                            v-for="model in models"
                            :key="model"
                            :value="model"
                        >
                            {{ model }}
                        </option>
                    </select>
                    <InputError :message="filterErrors.model" />
                </label>
                <Button :disabled="processing">Appliquer les filtres</Button>
            </Form>
            <dl class="grid gap-3 text-sm sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded border p-3">
                    <dt>Coût total connu</dt>
                    <dd class="font-bold">{{ cost(totals.known_cost) }}</dd>
                    <dd>{{ totals.unknown_costs }} appel(s) sans montant</dd>
                </div>
                <div class="rounded border p-3">
                    <dt>Appels</dt>
                    <dd class="font-bold">{{ amount(totals.calls) }}</dd>
                    <dd>
                        {{ totals.succeeded }} réussis,
                        {{ totals.failed }} échoués, {{ totals.pending }} en
                        cours, {{ totals.reconciled }} réconciliés
                    </dd>
                </div>
                <div class="rounded border p-3">
                    <dt>Tokens entrants connus</dt>
                    <dd class="font-bold">{{ amount(totals.input_tokens) }}</dd>
                    <dd>
                        {{ totals.unknown_input_tokens }} appel(s) sans mesure
                    </dd>
                </div>
                <div class="rounded border p-3">
                    <dt>Tokens sortants connus</dt>
                    <dd class="font-bold">
                        {{ amount(totals.output_tokens) }}
                    </dd>
                    <dd>
                        {{ totals.unknown_output_tokens }} appel(s) sans mesure
                    </dd>
                </div>
            </dl>
            <div class="grid min-w-0 gap-4 xl:grid-cols-2">
                <section
                    v-for="group in [
                        {
                            id: 'daily',
                            title: 'Coûts par jour (UTC)',
                            page: byDay,
                        },
                        {
                            id: 'users',
                            title: 'Coûts par utilisateur',
                            page: byUser,
                        },
                    ]"
                    :key="group.id"
                    class="min-w-0"
                >
                    <h3 :id="group.id" class="mb-2 font-semibold">
                        {{ group.title }}
                    </h3>
                    <div
                        class="overflow-x-auto"
                        role="region"
                        :aria-labelledby="group.id"
                        tabindex="0"
                    >
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b">
                                    <th scope="col">Jour ou compte</th>
                                    <th scope="col">Appels</th>
                                    <th scope="col">Coût connu</th>
                                    <th scope="col">Sans montant</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in group.page.data"
                                    :key="
                                        'day' in row
                                            ? row.day
                                            : (row.user_id ?? 'deleted')
                                    "
                                    class="border-b"
                                >
                                    <td class="py-2 pe-2">
                                        {{
                                            'day' in row
                                                ? row.day
                                                : (row.name ??
                                                  'Compte supprimé')
                                        }}
                                    </td>
                                    <td>{{ row.calls }}</td>
                                    <td>{{ cost(row.known_cost) }}</td>
                                    <td>{{ row.unknown_costs }}</td>
                                </tr>
                                <tr v-if="!group.page.data.length">
                                    <td colspan="4" class="py-3">
                                        Aucun appel sur cette période.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :label="group.title" :page="group.page" />
                </section>
            </div>
            <h3 id="history-heading" class="font-semibold">
                Historique des appels
            </h3>
            <div
                class="overflow-x-auto"
                role="region"
                aria-labelledby="history-heading"
                tabindex="0"
            >
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b [&>th]:p-2">
                            <th scope="col">Date UTC</th>
                            <th scope="col">Compte et campagne</th>
                            <th scope="col">Génération</th>
                            <th scope="col">Modèle et fournisseur</th>
                            <th scope="col">Tokens entrée / sortie</th>
                            <th scope="col">Coût</th>
                            <th scope="col">Durée</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Crédits</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="call in history.data"
                            :key="call.id"
                            class="border-b [&>td]:p-2"
                        >
                            <td class="whitespace-nowrap">
                                {{ timestamp(call.started_at) }}
                                <span class="block"
                                    >Appel n° {{ call.id }}</span
                                >
                            </td>
                            <td>
                                {{ call.user_name ?? 'Compte supprimé'
                                }}<span v-if="call.campaign_id" class="block"
                                    >Campagne n° {{ call.campaign_id }}</span
                                >
                            </td>
                            <td>{{ kinds[call.kind] ?? call.kind }}</td>
                            <td>
                                {{ call.model
                                }}<span class="block"
                                    >{{ call.provider
                                    }}<template v-if="call.upstream_provider">
                                        · {{ call.upstream_provider }}</template
                                    ></span
                                >
                            </td>
                            <td>
                                {{ amount(call.input_tokens) }} /
                                {{ amount(call.output_tokens) }}
                            </td>
                            <td>{{ cost(call.cost, call.currency) }}</td>
                            <td>
                                {{
                                    call.duration_ms === null
                                        ? 'Indisponible'
                                        : `${call.duration_ms} ms`
                                }}
                            </td>
                            <td>
                                {{ statuses[call.status]
                                }}<span
                                    v-if="call.error_category"
                                    class="block"
                                    >{{
                                        errors[call.error_category] ??
                                        call.error_category
                                    }}</span
                                >
                                <span
                                    v-if="call.status === 'pending'"
                                    class="block"
                                >
                                    {{
                                        call.dispatched_at
                                            ? 'Tentative d’envoi'
                                            : 'Envoi en attente'
                                    }}
                                </span>
                            </td>
                            <td>
                                {{ call.credits }}
                                {{
                                    call.status === 'failed' ||
                                    call.reconciliation === 'refund'
                                        ? 'restitués'
                                        : call.status === 'pending'
                                          ? 'réservés'
                                          : 'débités'
                                }}
                            </td>
                        </tr>
                        <tr v-if="!history.data.length">
                            <td colspan="9" class="p-3">
                                Aucun appel à afficher.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AdminPagination label="Historique des appels" :page="history" />
        </section>

        <AdminAiEconomics
            :from="filters.from"
            :to="filters.to"
            :model="filters.model"
            :report="economics"
            :kinds="kinds"
            :plan-names="planNames"
        />

        <section
            class="grid min-w-0 gap-4 rounded-lg border border-border bg-card p-4 text-card-foreground"
            aria-labelledby="credit-heading"
        >
            <h2 id="credit-heading" class="text-xl font-semibold">
                Crédits et paliers
            </h2>
            <p class="text-sm">
                Mois UTC {{ creditMonth.slice(0, 7) }}. Un changement de palier
                conserve les crédits déjà utilisés ou réservés.
            </p>
            <ul class="grid gap-3">
                <li
                    v-for="user in creditUsers.data"
                    :key="user.id"
                    class="grid min-w-0 gap-2 rounded border p-3 md:grid-cols-2"
                >
                    <div class="min-w-0">
                        <strong>{{ user.name }}</strong>
                        <p class="text-sm wrap-anywhere">{{ user.email }}</p>
                        <p class="text-sm">
                            {{ Math.max(0, quotas[user.ai_plan] - user.used) }}
                            crédits disponibles sur {{ quotas[user.ai_plan] }} ·
                            {{ user.used }} utilisés ou réservés
                        </p>
                    </div>
                    <Form
                        :action="aiPlan.url(user.id)"
                        method="patch"
                        :error-bag="`plan-${user.id}`"
                        :options="{ preserveScroll: true }"
                        class="flex flex-wrap items-end gap-2"
                        v-slot="{ processing, errors: planErrors }"
                    >
                        <label class="grid gap-1 text-sm">
                            Palier
                            <span class="sr-only">de {{ user.name }}</span>
                            <select
                                name="plan"
                                :value="user.ai_plan"
                                class="rounded border p-2"
                            >
                                <option
                                    v-for="(quota, plan) in quotas"
                                    :key="plan"
                                    :value="plan"
                                >
                                    {{ planNames[plan] ?? plan }} · {{ quota }}
                                </option>
                            </select>
                        </label>
                        <Button :disabled="processing">Enregistrer</Button>
                        <InputError :message="planErrors.plan" />
                    </Form>
                </li>
            </ul>
            <AdminPagination label="Comptes et crédits" :page="creditUsers" />
            <h3 class="font-semibold">Changements de palier</h3>
            <ul v-if="planChanges.data.length" class="grid gap-2 text-sm">
                <li v-for="change in planChanges.data" :key="change.id">
                    {{ timestamp(change.changed_at) }} UTC ·
                    {{ change.administrator ?? 'Compte supprimé' }} ·
                    {{ change.recipient ?? 'Compte supprimé' }} ·
                    {{ planNames[change.from_plan] }} →
                    {{ planNames[change.to_plan] }}
                </li>
            </ul>
            <p v-else class="text-sm">Aucun changement de palier.</p>
            <AdminPagination
                label="Changements de palier"
                :page="planChanges"
            />
        </section>
    </section>
</template>
