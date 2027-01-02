<script setup lang="ts">
import { formatAiCost, formatAiPrice } from '@/lib/aiCost';

type PlanEstimate = {
    plan: string;
    quota: number;
    price_eur: number;
    cost_usd: number | null;
    cost_eur: number | null;
    margin_eur: number | null;
    margin_percent: number | null;
};

defineProps<{
    from: string;
    to: string;
    model: string | null;
    report: {
        by_kind: {
            kind: string;
            attempts: number;
            measured: number;
            average_usd: string | number | null;
        }[];
        plans: PlanEstimate[];
        measured_successes: number;
        minimum_successes: number;
        unknown_costs: number;
        usd_to_eur: number | null;
        estimated_usd_per_credit: number | null;
    };
    kinds: Record<string, string>;
    planNames: Record<string, string>;
}>();

const percentage = new Intl.NumberFormat('fr-BE', { maximumFractionDigits: 1 });
function display(value: string | number | null, unit: string) {
    if (value === null) return 'Indisponible';
    return unit === '%'
        ? `${percentage.format(Number(value))} %`
        : formatAiCost(value, unit);
}
</script>

<template>
    <section class="admin-panel" aria-labelledby="economics-heading">
        <h2 id="economics-heading">Coûts observés et marge estimée</h2>
        <p>Du {{ from }} au {{ to }} UTC · {{ model ?? 'Tous les modèles' }}</p>
        <div
            class="admin-table"
            role="region"
            aria-label="Coûts observés par génération"
            tabindex="0"
        >
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b [&>th]:p-2">
                        <th scope="col">Génération</th>
                        <th scope="col">Appels mesurés / terminés</th>
                        <th scope="col">Coût moyen connu</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in report.by_kind"
                        :key="row.kind"
                        class="border-b [&>td]:p-2"
                    >
                        <td>{{ kinds[row.kind] ?? row.kind }}</td>
                        <td>{{ row.measured }} / {{ row.attempts }}</td>
                        <td>{{ display(row.average_usd, 'USD') }}</td>
                    </tr>
                    <tr v-if="!report.by_kind.length">
                        <td colspan="3" class="p-2">
                            Aucun appel réel terminé sur cette période.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-if="report.estimated_usd_per_credit === null" class="text-sm">
            Données insuffisantes pour une projection. Il faut au moins
            {{ report.minimum_successes }} réussites mesurées et aucun montant
            manquant parmi les tentatives terminées.
        </p>
        <p v-else class="text-sm">
            Coût observé par crédit débité :
            {{ display(report.estimated_usd_per_credit, 'USD') }}.
        </p>
        <p class="text-sm">
            {{ report.measured_successes }} réussites mesurées ·
            {{ report.unknown_costs }} montants indisponibles. Les projections
            supposent l’utilisation intégrale du quota et la même répartition
            des usages que pendant la période.
        </p>
        <p v-if="report.usd_to_eur === null" class="text-sm">
            Conversion et marge indisponibles. Le taux USD vers EUR doit être
            renseigné.
        </p>
        <p v-else class="text-sm">
            Hypothèse de conversion · 1 USD =
            {{ display(report.usd_to_eur, 'EUR') }}.
        </p>
        <div
            class="admin-table"
            role="region"
            aria-label="Projection par formule"
            tabindex="0"
        >
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b [&>th]:p-2">
                        <th scope="col">Formule</th>
                        <th scope="col">Quota</th>
                        <th scope="col">Prix mensuel</th>
                        <th scope="col">Coût IA estimé</th>
                        <th scope="col">Marge après coût IA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="plan in report.plans"
                        :key="plan.plan"
                        class="border-b [&>td]:p-2"
                    >
                        <td>{{ planNames[plan.plan] ?? plan.plan }}</td>
                        <td>{{ plan.quota }}</td>
                        <td>{{ formatAiPrice(plan.price_eur) }}</td>
                        <td>
                            {{ display(plan.cost_usd, 'USD')
                            }}<span
                                v-if="plan.cost_eur !== null"
                                class="block"
                                >{{ display(plan.cost_eur, 'EUR') }}</span
                            >
                        </td>
                        <td>
                            <span v-if="plan.price_eur > 0"
                                >{{ display(plan.margin_eur, 'EUR')
                                }}<template v-if="plan.margin_percent !== null">
                                    ·
                                    {{
                                        display(plan.margin_percent, '%')
                                    }}</template
                                ></span
                            >
                            <span v-else>Formule gratuite</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="text-sm">
            La marge affichée couvre uniquement le coût de l’IA. Taxes,
            hébergement et autres charges sont hors calcul.
        </p>
    </section>
</template>
