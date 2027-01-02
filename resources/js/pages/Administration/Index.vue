<script setup lang="ts">
import { Map, ShieldCheck, Users } from '@lucide/vue';
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import AdminAiEconomics from '@/components/AdminAiEconomics.vue';
import AdminPagination from '@/components/AdminPagination.vue';
import InputError from '@/components/InputError.vue';
import PageBanner from '@/components/PageBanner.vue';
import { formatAiCost } from '@/lib/aiCost';
import { Badge } from '@/components/ui/badge';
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
    tab: string;
    accountSearch: string;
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
const page = usePage();
const tabs = [
    { id: 'usage', label: 'Utilisation IA' },
    { id: 'pricing', label: 'Tarification' },
    { id: 'accounts', label: 'Comptes' },
    { id: 'simulations', label: 'Simulations' },
];

function selectTab(tab: string | number) {
    const query = new URLSearchParams(page.url.split('?')[1]);
    query.set('tab', String(tab));
    router.get(index.url(), Object.fromEntries(query), {
        preserveScroll: true,
        preserveState: true,
    });
}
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
    return value === null ? 'Indisponible' : formatAiCost(value, currency);
}

function timestamp(value: string) {
    return dateTime.format(new Date(value.replace(' ', 'T') + 'Z'));
}
</script>

<template>
    <Head title="Administration" />
    <div class="chronicles chronicles-workspace admin-page">
        <div class="admin-background" aria-hidden="true" />
        <PageBanner
            title="Administration de Chroniques"
            subtitle="Gérez les comptes, les crédits et les coûts de génération IA"
        />
        <div class="admin-content">
            <section class="admin-panel" aria-labelledby="overview-heading">
                <h2 id="overview-heading">Vue d’ensemble</h2>
                <dl class="grid gap-3 sm:grid-cols-3">
                    <div
                        v-for="indicator in [
                            {
                                label: 'Comptes',
                                count: usersCount,
                                icon: Users,
                            },
                            {
                                label: 'Administrateurs',
                                count: administratorsCount,
                                icon: ShieldCheck,
                            },
                            {
                                label: 'Campagnes',
                                count: campaignsCount,
                                icon: Map,
                            },
                        ]"
                        :key="indicator.label"
                        class="admin-indicator"
                    >
                        <dt>
                            <component
                                :is="indicator.icon"
                                class="size-5 shrink-0"
                                aria-hidden="true"
                            />
                            {{ indicator.label }}
                        </dt>
                        <dd>{{ amount(indicator.count) }}</dd>
                    </div>
                </dl>
            </section>

            <TabsRoot
                :model-value="tab"
                activation-mode="manual"
                @update:model-value="selectTab"
            >
                <TabsList
                    aria-label="Sections de l’administration"
                    class="admin-tabs"
                >
                    <TabsTrigger
                        v-for="item in tabs"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.label }}
                    </TabsTrigger>
                </TabsList>
                <TabsContent value="usage" class="admin-tab-content">
                    <section
                        class="admin-panel"
                        aria-labelledby="usage-heading"
                    >
                        <h2 id="usage-heading">Utilisation de l’IA</h2>
                        <Form
                            :action="index.url()"
                            method="get"
                            class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4"
                            v-slot="{ errors: filterErrors, processing }"
                        >
                            <input type="hidden" name="tab" value="usage" />
                            <input
                                type="hidden"
                                name="account_search"
                                :value="accountSearch"
                            />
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
                            <Button :disabled="processing"
                                >Appliquer les filtres</Button
                            >
                        </Form>
                        <dl
                            class="grid gap-3 text-sm sm:grid-cols-2 xl:grid-cols-4"
                        >
                            <div class="admin-metric">
                                <dt>Coût total connu</dt>
                                <dd class="font-bold">
                                    {{ cost(totals.known_cost) }}
                                </dd>
                                <dd>
                                    {{ totals.unknown_costs }} appel(s) sans
                                    montant
                                </dd>
                            </div>
                            <div class="admin-metric">
                                <dt>Appels</dt>
                                <dd class="font-bold">
                                    {{ amount(totals.calls) }}
                                </dd>
                                <dd>
                                    {{ totals.succeeded }} réussis,
                                    {{ totals.failed }} échoués,
                                    {{ totals.pending }} en cours,
                                    {{ totals.reconciled }} réconciliés
                                </dd>
                            </div>
                            <div class="admin-metric">
                                <dt>Tokens entrants connus</dt>
                                <dd class="font-bold">
                                    {{ amount(totals.input_tokens) }}
                                </dd>
                                <dd>
                                    {{ totals.unknown_input_tokens }} appel(s)
                                    sans mesure
                                </dd>
                            </div>
                            <div class="admin-metric">
                                <dt>Tokens sortants connus</dt>
                                <dd class="font-bold">
                                    {{ amount(totals.output_tokens) }}
                                </dd>
                                <dd>
                                    {{ totals.unknown_output_tokens }} appel(s)
                                    sans mesure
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
                                    class="admin-table"
                                    role="region"
                                    :aria-labelledby="group.id"
                                    tabindex="0"
                                >
                                    <table class="w-full text-left text-sm">
                                        <thead>
                                            <tr class="border-b">
                                                <th scope="col">
                                                    Jour ou compte
                                                </th>
                                                <th scope="col">Appels</th>
                                                <th scope="col">Coût connu</th>
                                                <th scope="col">
                                                    Sans montant
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr
                                                v-for="row in group.page.data"
                                                :key="
                                                    'day' in row
                                                        ? row.day
                                                        : (row.user_id ??
                                                          'deleted')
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
                                                <td>
                                                    {{ cost(row.known_cost) }}
                                                </td>
                                                <td>{{ row.unknown_costs }}</td>
                                            </tr>
                                            <tr v-if="!group.page.data.length">
                                                <td colspan="4" class="py-3">
                                                    Aucun appel sur cette
                                                    période.
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <AdminPagination
                                    :label="group.title"
                                    :page="group.page"
                                />
                            </section>
                        </div>
                    </section>

                    <section
                        class="admin-panel"
                        aria-labelledby="history-heading"
                    >
                        <h2 id="history-heading">Historique des appels</h2>
                        <div
                            class="admin-table"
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
                                        <th scope="col">
                                            Modèle et fournisseur
                                        </th>
                                        <th scope="col">
                                            Tokens entrée / sortie
                                        </th>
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
                                            {{
                                                call.user_name ??
                                                'Compte supprimé'
                                            }}<span
                                                v-if="call.campaign_id"
                                                class="block"
                                                >Campagne n°
                                                {{ call.campaign_id }}</span
                                            >
                                        </td>
                                        <td>
                                            {{ kinds[call.kind] ?? call.kind }}
                                        </td>
                                        <td>
                                            {{ call.model
                                            }}<span class="block"
                                                >{{ call.provider
                                                }}<template
                                                    v-if="
                                                        call.upstream_provider
                                                    "
                                                >
                                                    ·
                                                    {{
                                                        call.upstream_provider
                                                    }}</template
                                                ></span
                                            >
                                        </td>
                                        <td>
                                            {{ amount(call.input_tokens) }} /
                                            {{ amount(call.output_tokens) }}
                                        </td>
                                        <td>
                                            {{ cost(call.cost, call.currency) }}
                                        </td>
                                        <td>
                                            {{
                                                call.duration_ms === null
                                                    ? 'Indisponible'
                                                    : `${call.duration_ms} ms`
                                            }}
                                        </td>
                                        <td>
                                            <Badge
                                                class="admin-badge"
                                                :data-status="call.status"
                                            >
                                                {{ statuses[call.status] }}
                                            </Badge>
                                            <span
                                                v-if="call.error_category"
                                                class="block"
                                                >{{
                                                    errors[
                                                        call.error_category
                                                    ] ?? call.error_category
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
                                            <Badge
                                                class="admin-badge"
                                                variant="outline"
                                            >
                                                {{ call.credits }}
                                                {{
                                                    call.status === 'failed' ||
                                                    call.reconciliation ===
                                                        'refund'
                                                        ? 'restitués'
                                                        : call.status ===
                                                            'pending'
                                                          ? 'réservés'
                                                          : 'débités'
                                                }}
                                            </Badge>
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
                        <AdminPagination
                            label="Historique des appels"
                            :page="history"
                        />
                    </section>
                </TabsContent>
                <TabsContent value="pricing" class="admin-tab-content">
                    <AdminAiEconomics
                        :from="filters.from"
                        :to="filters.to"
                        :model="filters.model"
                        :report="economics"
                        :kinds="kinds"
                        :plan-names="planNames"
                    />
                </TabsContent>
                <TabsContent value="accounts" class="admin-tab-content">
                    <section
                        class="admin-panel"
                        aria-labelledby="credit-heading"
                    >
                        <h2 id="credit-heading">Crédits et paliers</h2>
                        <p class="text-sm">
                            Mois UTC {{ creditMonth.slice(0, 7) }}. Un
                            changement de palier conserve les crédits déjà
                            utilisés ou réservés.
                        </p>
                        <Form
                            :action="index.url()"
                            method="get"
                            :options="{ preserveScroll: true }"
                            class="flex flex-wrap items-end gap-3"
                            v-slot="{ errors: searchErrors, processing }"
                        >
                            <input type="hidden" name="tab" value="accounts" />
                            <input
                                type="hidden"
                                name="from"
                                :value="filters.from"
                            />
                            <input
                                type="hidden"
                                name="to"
                                :value="filters.to"
                            />
                            <input
                                type="hidden"
                                name="model"
                                :value="filters.model ?? ''"
                            />
                            <label class="grid w-full max-w-sm gap-1">
                                Nom ou adresse e-mail
                                <input
                                    type="search"
                                    name="account_search"
                                    :value="accountSearch"
                                    maxlength="120"
                                    class="rounded border p-2"
                                />
                                <InputError
                                    :message="searchErrors.account_search"
                                />
                            </label>
                            <Button :disabled="processing">Rechercher</Button>
                        </Form>
                        <div
                            class="admin-table"
                            role="region"
                            aria-labelledby="credit-heading"
                            tabindex="0"
                        >
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr>
                                        <th scope="col">Compte</th>
                                        <th scope="col">Crédits</th>
                                        <th scope="col">Palier actuel</th>
                                        <th scope="col">Modifier le palier</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="user in creditUsers.data"
                                        :key="user.id"
                                        class="border-b"
                                    >
                                        <th scope="row">
                                            {{ user.name }}
                                            <span class="block font-normal">{{
                                                user.email
                                            }}</span>
                                        </th>
                                        <td>
                                            <Badge
                                                class="admin-badge"
                                                variant="outline"
                                            >
                                                {{
                                                    Math.max(
                                                        0,
                                                        quotas[user.ai_plan] -
                                                            user.used,
                                                    )
                                                }}
                                                disponibles sur
                                                {{ quotas[user.ai_plan] }}
                                            </Badge>
                                            <span class="mt-1 block"
                                                >{{ user.used }} utilisés ou
                                                réservés</span
                                            >
                                        </td>
                                        <td>
                                            {{
                                                planNames[user.ai_plan] ??
                                                user.ai_plan
                                            }}
                                        </td>
                                        <td>
                                            <Form
                                                :action="aiPlan.url(user.id)"
                                                method="patch"
                                                :error-bag="`plan-${user.id}`"
                                                :options="{
                                                    preserveScroll: true,
                                                }"
                                                class="flex flex-wrap items-center gap-2"
                                                v-slot="{
                                                    processing,
                                                    errors: planErrors,
                                                }"
                                            >
                                                <label>
                                                    <span class="sr-only"
                                                        >Nouveau palier de
                                                        {{ user.name }}</span
                                                    >
                                                    <select
                                                        name="plan"
                                                        :value="user.ai_plan"
                                                        class="rounded border p-2"
                                                    >
                                                        <option
                                                            v-for="(
                                                                quota, plan
                                                            ) in quotas"
                                                            :key="plan"
                                                            :value="plan"
                                                        >
                                                            {{
                                                                planNames[
                                                                    plan
                                                                ] ?? plan
                                                            }}
                                                            · {{ quota }}
                                                        </option>
                                                    </select>
                                                </label>
                                                <Button :disabled="processing"
                                                    >Enregistrer</Button
                                                >
                                                <InputError
                                                    :message="planErrors.plan"
                                                />
                                            </Form>
                                        </td>
                                    </tr>
                                    <tr v-if="!creditUsers.data.length">
                                        <td colspan="4">
                                            Aucun compte trouvé.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <AdminPagination
                            label="Comptes et crédits"
                            :page="creditUsers"
                        />
                    </section>
                    <section
                        class="admin-panel"
                        aria-labelledby="plan-changes-heading"
                    >
                        <h2 id="plan-changes-heading">Changements de palier</h2>
                        <ul
                            v-if="planChanges.data.length"
                            class="grid gap-2 text-sm"
                        >
                            <li
                                v-for="change in planChanges.data"
                                :key="change.id"
                            >
                                {{ timestamp(change.changed_at) }} UTC ·
                                {{ change.administrator ?? 'Compte supprimé' }}
                                · {{ change.recipient ?? 'Compte supprimé' }} ·
                                {{ planNames[change.from_plan] }} →
                                {{ planNames[change.to_plan] }}
                            </li>
                        </ul>
                        <p v-else class="text-sm">
                            Aucun changement de palier.
                        </p>
                        <AdminPagination
                            label="Changements de palier"
                            :page="planChanges"
                        />
                    </section>
                </TabsContent>
                <TabsContent value="simulations" class="admin-tab-content">
                    <section class="admin-panel" aria-labelledby="demo-heading">
                        <h2 id="demo-heading" class="text-xl font-semibold">
                            Simulation des erreurs IA
                        </h2>
                        <p v-if="demo" class="text-sm">
                            Le scénario reste actif pour cette session. Les
                            générations de démonstration sont gratuites et
                            OpenRouter est désactivé dans cet environnement.
                        </p>
                        <Form
                            v-if="demo"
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
                                    <option value="timeout">
                                        Délai dépassé
                                    </option>
                                    <option value="unavailable">
                                        Fournisseur indisponible
                                    </option>
                                    <option value="credits">
                                        Crédits épuisés
                                    </option>
                                    <option value="invalid">
                                        Réponse inexploitable
                                    </option>
                                </select>
                                <InputError :message="demoErrors.scenario" />
                            </label>
                            <Button :disabled="processing"
                                >Appliquer le scénario</Button
                            >
                        </Form>
                        <p v-if="demo?.scenario" role="status" class="text-sm">
                            Simulation active pour les générations de cette
                            session.
                        </p>
                        <p v-if="!demo" class="text-sm">
                            Les simulations sont disponibles sur l’environnement
                            de démonstration lorsqu’elles y sont activées.
                        </p>
                    </section>
                </TabsContent>
            </TabsRoot>
        </div>
    </div>
</template>

<style scoped>
.admin-page {
    --foreground: #301b0c;
    --muted-foreground: #644a2e;
    --ring: #80530e;
    --border: #bb9259;
    --admin-gold: #d6a957;
    --admin-gold-text: #efc575;
    --admin-night: #142231;
    position: relative;
    isolation: isolate;
    flex: 1 0 auto;
    min-width: 0;
    padding: 0 clamp(0.75rem, 2.6vw, 3rem) clamp(3rem, 5vw, 6rem);
    border: 1px solid #ad7940;
    border-radius: 0.875rem;
    background-color: #f7e6c6;
    color: var(--foreground);
    box-shadow: 0 4px 12px #080c1490;
}

.admin-background {
    position: absolute;
    inset: 0;
    z-index: -1;
    clip-path: inset(0 round 0.875rem);
    pointer-events: none;
}

.admin-background::before {
    position: fixed;
    inset: 0;
    background: url('/images/campaigns/campaigns-background-vertical.png')
        center / cover no-repeat;
    content: '';
}

@media (min-aspect-ratio: 1/1) {
    .admin-background::before {
        background-position: center bottom;
    }
}

.admin-content {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: clamp(0.9rem, 1.8vw, 1.65rem);
    width: min(100%, 72rem);
    margin-inline: auto;
}

.admin-content :deep(.admin-panel) {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1rem;
    padding: clamp(0.85rem, 2vw, 1.5rem);
    border: 1px solid #ad7940;
    border-radius: 0.875rem;
    background: #fff3da;
    box-shadow:
        0 3px 8px #301b0c33,
        inset 0 0 0 3px #f4dfb7;
}

.admin-content :deep(.admin-panel > h2) {
    width: fit-content;
    padding-block-end: 0.35rem;
    border-block-end: 1px solid #ad7940;
    font-size: clamp(1.05rem, 2vw, 1.35rem);
    font-weight: 700;
}

.admin-indicator {
    min-width: 0;
    padding: clamp(0.75rem, 2vw, 1rem);
    border: 1px solid var(--admin-gold);
    border-radius: 0.625rem;
    background: var(--admin-night);
    box-shadow: 0 2px 6px #0e182646;
}

.admin-indicator dt {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    color: #fff3da;
}

.admin-indicator dt svg {
    color: var(--admin-gold-text);
}

.admin-indicator dd {
    margin-block-start: 0.35rem;
    font-family: var(--font-heading);
    font-size: 1.55rem;
    font-weight: 700;
    color: #ffe0a2;
}

.admin-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-block-end: 1rem;
}

.admin-tabs button {
    flex: 1 1 9rem;
    min-height: 2.75rem;
    padding: 0.45rem 0.8rem;
    border: 1px solid var(--admin-gold);
    border-radius: 0.5rem;
    background: var(--admin-night);
    color: #ffe0a2;
    font-family: var(--font-heading);
    font-weight: 700;
}

.admin-tabs button:hover {
    background: #263d55;
}

.admin-tabs button[data-state='active'] {
    border-color: #80530e;
    background: #f3d9a1;
    color: #301b0c;
    box-shadow: inset 0 -3px #ad7940;
}

.admin-tab-content:not([hidden]) {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: clamp(0.9rem, 1.8vw, 1.65rem);
}

.admin-metric {
    min-width: 0;
    padding: 0.75rem;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    background: #f7e6c6;
}

.admin-metric dt {
    font-weight: 600;
}

.admin-metric dd:first-of-type {
    margin-block: 0.25rem;
    font-size: 1.25rem;
    font-variant-numeric: tabular-nums;
}

.admin-content :deep(.admin-table) {
    min-width: 0;
    overflow-x: auto;
    border: 1px solid var(--border);
    border-radius: 0.5rem;
    background: #fff8e9;
}

.admin-content :deep(.admin-table table) {
    min-width: max-content;
}

.admin-content :deep(.admin-table thead) {
    background: var(--admin-night);
    color: var(--admin-gold-text);
}

.admin-content :deep(.admin-table th),
.admin-content :deep(.admin-table td) {
    padding: 0.7rem 0.85rem;
    vertical-align: middle;
}

.admin-content :deep(.admin-table thead th) {
    color: #ffe0a2;
}

.admin-content :deep(.admin-table tbody tr:nth-child(even)) {
    background: #f7ead0;
}

.admin-content :is(input, select) {
    width: 100%;
    max-width: 100%;
    border-color: var(--border);
    background-color: #fff8e9;
    color: var(--foreground);
}

.admin-content :deep(button[data-slot='button']) {
    border: 1px solid var(--admin-gold);
    background: var(--admin-night);
    color: var(--admin-gold-text);
}

.admin-content :deep(button[data-slot='button']:hover:enabled) {
    background: #263d55;
    border-color: #ffe0a2;
}

.admin-badge {
    border-color: #ad7940;
    background: #f7e6c6;
    color: #58350e;
}

.admin-badge[data-status='succeeded'] {
    border-color: #648054;
    background: #e4efd8;
    color: #274321;
}

.admin-badge[data-status='failed'] {
    border-color: #a45e50;
    background: #fae4da;
    color: #762f25;
}
</style>
