<script setup lang="ts">
import { Coins } from '@lucide/vue';
import { computed } from 'vue';
import type { PlaceGenerationPricing } from '@/lib/campaignPlaces';
import {
    plans,
    proposedGenerationCredits,
    proposedImageOffer,
} from '@/lib/pricing';

const props = withDefaults(
    defineProps<{
        pricing: PlaceGenerationPricing;
        kind: 'place' | 'quest';
        showText?: boolean;
    }>(),
    { showText: true },
);
const textCredits = computed(() => proposedGenerationCredits[props.kind]);
const imageOffer = computed(() =>
    proposedImageOffer(
        props.pricing.image?.quality,
        props.pricing.image?.resolution,
    ),
);
</script>

<template>
    <aside class="place-pricing" aria-labelledby="place-pricing-title">
        <h3 id="place-pricing-title" class="place-pricing-title">
            <Coins aria-hidden="true" />
            Tarifs et crédits de génération
        </h3>
        <dl class="place-pricing-actions">
            <div>
                <dt>Création manuelle</dt>
                <dd>
                    <strong class="place-pricing-badge">
                        {{ proposedGenerationCredits.manual }} crédit
                    </strong>
                    <p v-if="kind === 'quest'">
                        Renseignez librement les informations de votre quête et
                        modifiez-la à tout moment. Aucun crédit IA consommé.
                    </p>
                    <p v-else>
                        Créez et modifiez librement votre lieu. Aucun crédit IA
                        consommé.
                    </p>
                </dd>
            </div>
            <div v-if="showText">
                <dt>
                    {{
                        kind === 'quest'
                            ? 'Génération de quête avec l’IA'
                            : 'Génération de lieu avec l’IA'
                    }}
                </dt>
                <dd>
                    <span class="place-pricing-caption">Barème de crédits</span>
                    <strong class="place-pricing-badge">
                        {{ textCredits }} crédits
                    </strong>
                    <p v-if="kind === 'quest'">
                        Décrivez votre idée. L’IA prépare une proposition
                        adaptée au contexte et à l’univers de la campagne.
                        Relisez-la et modifiez-la avant de l’enregistrer.
                    </p>
                    <p v-else>
                        Obtenez une description adaptée à l’univers de la
                        campagne. Vous pouvez modifier la proposition avant de
                        l’enregistrer.
                    </p>
                </dd>
            </div>
            <div v-if="imageOffer">
                <dt>
                    {{
                        kind === 'quest'
                            ? 'Illustrations de quête'
                            : 'Génération d’une illustration'
                    }}
                </dt>
                <dd>
                    <span class="place-pricing-caption"
                        >{{ imageOffer.label }} · Barème de crédits</span
                    >
                    <strong class="place-pricing-badge"
                        >{{ imageOffer.credits }} crédits</strong
                    >
                    <p>
                        L’illustration est facultative et se génère séparément
                        du texte.
                    </p>
                </dd>
            </div>
        </dl>

        <table v-if="kind === 'quest'" class="place-pricing-table">
            <thead>
                <tr>
                    <th scope="col">Action</th>
                    <th scope="col">Crédits par appel</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row">Création manuelle</th>
                    <td>{{ proposedGenerationCredits.manual }}</td>
                </tr>
                <tr v-if="showText">
                    <th scope="row">Génération d’une quête</th>
                    <td>{{ textCredits }}</td>
                </tr>
                <tr v-if="imageOffer">
                    <th scope="row">{{ imageOffer.label }}</th>
                    <td>{{ imageOffer.credits }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="kind === 'quest'" class="place-pricing-notice">
            Les crédits applicatifs sont distincts du coût facturé par le
            fournisseur.
        </p>

        <component
            :is="kind === 'quest' ? 'details' : 'section'"
            class="place-pricing-plans"
            aria-labelledby="place-pricing-plans-title"
        >
            <summary v-if="kind === 'quest'" id="place-pricing-plans-title">
                Voir les formules
            </summary>
            <h4 v-else id="place-pricing-plans-title">Vos crédits</h4>
            <dl class="place-pricing-plan-grid">
                <div v-for="plan in plans" :key="plan.id">
                    <dt>{{ plan.name }}</dt>
                    <dd>
                        {{ plan.price
                        }}<template v-if="plan.id !== 'bronze'">
                            par mois</template
                        >
                    </dd>
                    <dd>
                        <strong>{{ plan.credits }} crédits</strong> par mois
                    </dd>
                </div>
            </dl>
            <p>
                Le quota se renouvelle au début du mois UTC. Un administrateur
                attribue les paliers. Les paiements et les recharges sont
                inactifs.
            </p>
        </component>
    </aside>
</template>

<style scoped>
.place-pricing {
    grid-column: 1 / -1;
    min-width: 0;
    margin-block-start: 1rem;
    padding: clamp(0.75rem, 3cqi, 1.5rem);
    border: 3px double var(--campaign-border);
    border-radius: 0.65rem;
    background: var(--campaign-surface);
    line-height: 1.5;
}

.place-pricing-title {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    margin-block-end: 0.65rem;
    color: var(--campaign-accent);
    text-align: center;
}

.place-pricing-title svg {
    flex: none;
    width: 1.2em;
    height: 1.2em;
}

.place-pricing-title::before,
.place-pricing-title::after {
    flex: 1;
    max-width: 5rem;
    border-block-start: 1px solid var(--campaign-border);
    content: '';
}

.place-pricing-actions > div {
    padding-block: 0.65rem;
    border-block-end: 1px solid var(--campaign-border);
}

.place-pricing :is(dt, h4) {
    color: var(--campaign-accent);
    font-weight: 700;
}

.place-pricing-badge {
    display: inline-block;
    margin-block: 0.25rem;
    padding: 0.1rem 0.65rem;
    border: 1px solid var(--campaign-border);
    border-radius: 999px;
    background: color-mix(
        in srgb,
        var(--campaign-surface),
        var(--campaign-border) 18%
    );
    color: var(--campaign-accent);
}

.place-pricing-caption {
    margin-inline-end: 0.4rem;
    font-size: 0.85rem;
}

.place-pricing-table {
    width: 100%;
    margin-block-start: 0.75rem;
    overflow-wrap: anywhere;
}

.place-pricing-table :is(th, td) {
    padding: 0.35rem 0.5rem;
    border-block-end: 1px solid var(--campaign-border);
    text-align: start;
}

.place-pricing-table :is(thead, td) {
    color: var(--campaign-accent);
    font-weight: 700;
}

.place-pricing-table td,
.place-pricing-table thead th:last-child {
    text-align: end;
}

.place-pricing-notice {
    margin-block-start: 0.5rem;
    font-size: 0.875rem;
}

.place-pricing-plans summary {
    color: var(--campaign-accent);
    cursor: pointer;
    font-weight: 700;
}

.place-pricing-plans[open] .place-pricing-plan-grid,
.place-pricing-plans[open] > p {
    margin-block-start: 0.55rem;
}

.place-pricing-plans {
    display: grid;
    gap: 0.55rem;
    margin-block-start: 0.75rem;
}

.place-pricing-plan-grid {
    display: grid;
    gap: 0.5rem;
}

.place-pricing-plan-grid > div {
    padding: 0.5rem 0.65rem;
    border: 1px solid var(--campaign-border);
    border-radius: 0.35rem;
}

.place-pricing-plans > p {
    font-size: 0.875rem;
}

@container campaign-editor (min-width: 31rem) {
    .place-pricing-plan-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

[data-campaign-theme='starwars'] .place-pricing {
    border-style: solid;
    background: color-mix(
        in srgb,
        var(--campaign-surface),
        var(--campaign-border) 10%
    );
    box-shadow: inset 0 0 0 2px var(--campaign-surface);
}

[data-campaign-theme='starwars']
    .place-pricing
    :is(.place-pricing-title, .place-pricing-badge, h4) {
    font-family: ui-monospace, monospace;
}
</style>
