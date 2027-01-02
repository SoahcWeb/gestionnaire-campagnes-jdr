<script setup lang="ts">
import CampaignGenerationForm from '@/components/CampaignGenerationForm.vue';
import type { GenerationRequest } from '@/lib/campaignGeneration';
import type { PlaceGenerationContext } from '@/lib/campaignPlaces';

defineProps<{
    context: PlaceGenerationContext;
    busy: boolean;
    disabled?: boolean;
    error: string;
    hasProposal: boolean;
}>();

defineEmits<{ generate: [input: GenerationRequest]; manual: [] }>();
</script>

<template>
    <section class="mt-4 grid gap-3" aria-labelledby="place-ai-title">
        <h3 id="place-ai-title">Générer un lieu avec l’IA</h3>
        <details class="rounded-md border p-3">
            <summary class="cursor-pointer font-semibold">
                Contexte de la campagne
            </summary>
            <div class="mt-2 grid gap-2 whitespace-pre-wrap">
                <p>{{ context.name }}</p>
                <p v-if="context.gameType">{{ context.gameType }}</p>
                <p v-if="context.description">{{ context.description }}</p>
                <p v-if="context.context">{{ context.context }}</p>
                <p v-if="context.includeThemes">
                    Thèmes à inclure — {{ context.includeThemes }}
                </p>
                <p v-if="context.avoidThemes">
                    Thèmes à éviter — {{ context.avoidThemes }}
                </p>
            </div>
        </details>
        <CampaignGenerationForm
            kind="place"
            :busy="busy"
            :disabled="disabled"
            :error="error"
            :has-proposal="hasProposal"
            @generate="$emit('generate', $event)"
            @manual="$emit('manual')"
        />
    </section>
</template>
