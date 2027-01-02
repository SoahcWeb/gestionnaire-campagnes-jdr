<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageBanner from '@/components/PageBanner.vue';
import PricingComparison from '@/components/PricingComparison.vue';
import PricingPlans from '@/components/PricingPlans.vue';
import PricingTopUps from '@/components/PricingTopUps.vue';
import {
    generationCosts,
    pricingFaq,
    pricingSubtitle,
    pricingTitle,
} from '@/lib/pricing';
import { dashboard, home, register } from '@/routes';
</script>

<template>
    <Head title="Tarifs et crédits" />
    <div class="pricing-page">
        <nav
            class="pricing-navigation pricing-shell"
            aria-label="Navigation des tarifs"
        >
            <a :href="home.url() + '#tarifs'">Retour aux tarifs de l’accueil</a>
            <Link v-if="$page.props.auth.user" :href="dashboard()"
                >Tableau de bord</Link
            >
        </nav>
        <main class="pricing-shell">
            <PageBanner
                title="Les offres de Chroniques"
                :subtitle="pricingSubtitle"
            />

            <section class="pricing-section" aria-labelledby="pricing-plans">
                <h2 id="pricing-plans">{{ pricingTitle }}</h2>
                <PricingPlans />
            </section>

            <section
                class="pricing-section pricing-parchment"
                aria-labelledby="pricing-compare"
            >
                <h2 id="pricing-compare">Comparer les fonctionnalités</h2>
                <PricingComparison />
            </section>

            <section
                class="pricing-section pricing-parchment"
                aria-labelledby="pricing-credits"
            >
                <h2 id="pricing-credits">Comment fonctionnent les crédits ?</h2>
                <p>
                    Les crédits sont une unité d’usage de Chroniques. Le
                    fournisseur IA facture séparément ses appels en dollars.
                </p>
                <div class="pricing-credit-layout">
                    <ul>
                        <li>
                            Les crédits servent aux générations IA. La création
                            manuelle ne consomme aucun crédit.
                        </li>
                        <li>
                            Le quota se renouvelle au premier jour du mois UTC.
                            Le solde restant ne se reporte pas.
                        </li>
                        <li>
                            Une génération réserve ses crédits avant l’appel. Un
                            appel fournisseur échoué libère ces crédits.
                        </li>
                        <li>
                            Les paliers sont attribués par l’administration.
                        </li>
                    </ul>
                    <table class="pricing-table pricing-costs">
                        <caption>
                            Crédits par génération
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Génération</th>
                                <th scope="col">Crédits</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="[label, cost] in generationCosts"
                                :key="label"
                            >
                                <th scope="row">{{ label }}</th>
                                <td>{{ cost }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="pricing-section" aria-labelledby="pricing-top-ups">
                <h2 id="pricing-top-ups">Recharges de crédits</h2>
                <PricingTopUps />
            </section>

            <section
                class="pricing-section pricing-parchment"
                aria-labelledby="pricing-faq"
            >
                <h2 id="pricing-faq">Questions fréquentes</h2>
                <details
                    v-for="[question, answer] in pricingFaq"
                    :key="question"
                    class="pricing-faq-item"
                >
                    <summary>{{ question }}</summary>
                    <p>{{ answer }}</p>
                </details>
            </section>

            <section
                class="pricing-section pricing-final"
                aria-labelledby="pricing-start"
            >
                <h2 id="pricing-start">Prêt à lancer votre campagne ?</h2>
                <Link
                    :href="$page.props.auth.user ? dashboard() : register()"
                    class="pricing-button"
                >
                    {{
                        $page.props.auth.user
                            ? 'Ouvrir mon tableau de bord'
                            : 'Commencer gratuitement'
                    }}
                </Link>
            </section>
        </main>
    </div>
</template>
