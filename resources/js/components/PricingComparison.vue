<script setup lang="ts">
import { comparison, plans } from '@/lib/pricing';
</script>

<template>
    <p id="pricing-comparison-note">
        « Disponible » désigne une fonction déjà présente. Les valeurs du
        tableau décrivent les futures formules. Les quotas, le stockage par
        formule et la répartition des thèmes sont proposés. Les générations IA
        existantes nécessitent une configuration du fournisseur.
    </p>
    <div
        class="pricing-table-scroll"
        role="region"
        aria-label="Comparatif des formules"
        tabindex="0"
    >
        <table
            class="pricing-table pricing-comparison"
            aria-describedby="pricing-comparison-note"
        >
            <thead>
                <tr>
                    <th scope="col">Fonctionnalités</th>
                    <th
                        v-for="plan in plans"
                        :key="plan.id"
                        scope="col"
                        :data-metal="plan.id"
                    >
                        {{ plan.name }}
                    </th>
                </tr>
            </thead>
            <tbody v-for="group in comparison" :key="group.title">
                <tr class="pricing-table-group">
                    <th scope="rowgroup" colspan="4">{{ group.title }}</th>
                </tr>
                <tr v-for="row in group.rows" :key="row.label">
                    <th scope="row">
                        {{ row.label }}
                        <small class="pricing-feature-status">{{
                            row.status
                        }}</small>
                    </th>
                    <td
                        v-for="(value, index) in row.values"
                        :key="plans[index].id"
                    >
                        <template
                            v-if="typeof value === 'boolean' || value === '∞'"
                        >
                            <span aria-hidden="true">{{
                                value === true
                                    ? '✓'
                                    : value === false
                                      ? '—'
                                      : '∞'
                            }}</span>
                            <span class="sr-only">{{
                                value === true
                                    ? 'Inclus'
                                    : value === false
                                      ? 'Non inclus'
                                      : 'Illimité'
                            }}</span>
                        </template>
                        <template v-else>{{ value }}</template>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
