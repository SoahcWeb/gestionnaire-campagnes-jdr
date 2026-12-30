<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { planHighlights, plans } from '@/lib/pricing';
import { dashboard, register } from '@/routes';
</script>

<template>
    <p class="pricing-disclosure">
        Les formules, tarifs et quotas ci-dessous sont proposés. Le compte
        gratuit est accessible aujourd’hui. Les abonnements payants et les
        crédits ne sont pas encore activés.
    </p>
    <p class="pricing-disclosure">
        Aujourd’hui, vous pouvez créer des campagnes privées, gérer les quêtes,
        les lieux et les invitations, et utiliser les générateurs IA lorsqu’ils
        sont configurés.
    </p>
    <div class="pricing-grid">
        <article
            v-for="plan in plans"
            :key="plan.id"
            class="pricing-card"
            :data-metal="plan.id"
        >
            <header class="pricing-card-header">
                <h3>{{ plan.name }}</h3>
                <span v-if="plan.id === 'argent'" class="pricing-badge"
                    >Offre recommandée</span
                >
            </header>
            <p class="pricing-price">
                {{ plan.price }}
                <small v-if="plan.id !== 'bronze'">/ mois</small>
            </p>
            <p>{{ plan.description }}</p>
            <ul class="pricing-benefits">
                <li v-for="feature in planHighlights(plan)" :key="feature">
                    <Check aria-hidden="true" />
                    {{ feature }}
                </li>
            </ul>
            <div class="pricing-card-action">
                <template v-if="plan.id === 'bronze'">
                    <Link
                        :href="$page.props.auth.user ? dashboard() : register()"
                        class="pricing-button"
                    >
                        {{ plan.action }}
                    </Link>
                    <small>Compte gratuit disponible</small>
                </template>
                <template v-else>
                    <button class="pricing-button" type="button" disabled>
                        {{ plan.action }}
                    </button>
                    <small>Souscription indisponible</small>
                </template>
            </div>
        </article>
    </div>
</template>
