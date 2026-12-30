<script setup lang="ts">
import { Coins } from '@lucide/vue';
import { topUps } from '@/lib/pricing';
</script>

<template>
    <p class="pricing-disclosure">
        Prix proposés. L’achat de recharges est indisponible pour le moment.
    </p>
    <div class="pricing-grid">
        <article
            v-for="pack in topUps"
            :key="pack.id"
            :data-metal="pack.id"
            class="pricing-card pricing-pack"
        >
            <Coins aria-hidden="true" />
            <h3>{{ pack.name }}</h3>
            <p>{{ pack.credits }} crédits</p>
            <p class="pricing-price">{{ pack.price }}</p>
            <button type="button" class="pricing-button" disabled>
                Recharger mes crédits
            </button>
        </article>
    </div>
</template>
