<script setup lang="ts">
import { reactive } from 'vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { GenerationRequest } from '@/lib/campaignGeneration';

defineProps<{
    kind: 'campaign' | 'place' | 'quest';
    busy: boolean;
    disabled?: boolean;
    error: string;
    hasProposal: boolean;
    characters?: { id: number; name: string }[];
}>();

const emit = defineEmits<{
    generate: [input: GenerationRequest];
    manual: [];
}>();
const input = reactive({
    idea: '',
    constraints: '',
    participant_ids: [] as number[],
    party_details: '',
});
const generateLabels = {
    campaign: 'Générer une campagne',
    place: 'Générer un lieu',
    quest: 'Générer une quête',
};
</script>

<template>
    <form
        class="mt-4 grid gap-3"
        :aria-busy="busy"
        @submit.prevent="!busy && !disabled && emit('generate', input)"
    >
        <div class="grid gap-2">
            <Label :for="`ai-${kind}-idea`">Idée de départ (facultatif)</Label>
            <textarea
                :id="`ai-${kind}-idea`"
                v-model="input.idea"
                class="chronicles-textarea"
                rows="3"
                maxlength="5000"
            />
        </div>
        <div class="grid gap-2">
            <Label :for="`ai-${kind}-constraints`"
                >Contraintes ou éléments à inclure ou à éviter</Label
            >
            <textarea
                :id="`ai-${kind}-constraints`"
                v-model="input.constraints"
                class="chronicles-textarea"
                rows="2"
                maxlength="5000"
            />
        </div>
        <fieldset
            v-if="characters?.length"
            class="grid gap-2 rounded-md border p-3"
        >
            <legend>Personnages participants</legend>
            <label
                v-for="character in characters"
                :key="character.id"
                class="flex items-start gap-2"
            >
                <input
                    v-model="input.participant_ids"
                    type="checkbox"
                    class="mt-1"
                    :value="character.id"
                />
                {{ character.name }}
            </label>
        </fieldset>
        <div v-if="kind === 'quest'" class="grid gap-2">
            <Label for="ai-quest-party"
                >Niveaux, classes, capacités ou autres précisions
                (facultatif)</Label
            >
            <textarea
                id="ai-quest-party"
                v-model="input.party_details"
                class="chronicles-textarea"
                rows="2"
                maxlength="5000"
            />
        </div>
        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
        <Button
            type="submit"
            class="justify-self-start"
            :disabled="busy || disabled"
        >
            {{
                busy
                    ? 'Génération en cours…'
                    : error
                      ? 'Réessayer'
                      : hasProposal
                        ? 'Régénérer la proposition'
                        : generateLabels[kind]
            }}
        </Button>
        <Button
            v-if="error"
            type="button"
            variant="outline"
            class="justify-self-start"
            :disabled="busy || disabled"
            @click="emit('manual')"
        >
            Continuer en création manuelle
        </Button>
    </form>
</template>
