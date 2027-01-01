<script setup lang="ts">
import { Check } from '@lucide/vue';

defineProps<{
    step: number;
    furthest: number;
    steps: { title: string; advice: string }[];
    locked: boolean;
}>();
const emit = defineEmits<{ select: [step: number] }>();
</script>

<template>
    <aside class="campaign-guide" aria-labelledby="campaign-guide-heading">
        <h3 id="campaign-guide-heading">Guide de création</h3>
        <progress
            :value="step + 1"
            :max="steps.length"
            :aria-label="`Étape ${step + 1} sur ${steps.length}`"
        />
        <div class="campaign-guide-current" aria-live="polite">
            <h4>Étape {{ step + 1 }} — {{ steps[step].title }}</h4>
            <p>{{ steps[step].advice }}</p>
        </div>
        <ol class="campaign-guide-steps" role="list">
            <li v-for="(item, index) in steps" :key="item.title">
                <button
                    type="button"
                    :aria-current="index === step ? 'step' : undefined"
                    :disabled="locked || index > furthest"
                    @click="emit('select', index)"
                >
                    <span class="campaign-guide-number">{{ index + 1 }}</span>
                    <span>{{ item.title }}</span>
                    <span v-if="index < furthest" class="campaign-guide-check">
                        <Check aria-hidden="true" />
                        <span class="sr-only">Étape complétée</span>
                    </span>
                </button>
            </li>
        </ol>
    </aside>
</template>

<style scoped>
.campaign-guide {
    display: grid;
    align-content: start;
    gap: 0.85rem;
    min-width: 0;
    padding: clamp(0.65rem, 2vw, 1.25rem);
    border: solid transparent;
    border-width: clamp(1.25rem, 2.8vw, 2.25rem) clamp(0.75rem, 1.8vw, 1.5rem);
    border-image: url('/images/campaigns/themes/campaign-info-frame-dnd5e.png')
        92 125 stretch;
    background: #ffe4b6 padding-box;
    overflow-wrap: anywhere;
}

.campaign-guide h3 {
    font-size: clamp(1.25rem, 2.25vw, 1.65rem);
    line-height: 1.15;
}

.campaign-guide progress {
    appearance: none;
    width: 100%;
    height: 0.5rem;
    overflow: hidden;
    border: 0;
    border-radius: 0.25rem;
    background: #e8c486;
}

.campaign-guide progress::-webkit-progress-bar {
    background: #e8c486;
}

.campaign-guide progress::-webkit-progress-value {
    background: #936018;
}

.campaign-guide progress::-moz-progress-bar {
    background: #936018;
}

.campaign-guide-current {
    display: grid;
    gap: 0.35rem;
}

.campaign-guide h4 {
    font-weight: 700;
}

.campaign-guide-steps {
    display: grid;
    gap: 0.3rem;
    border-top: 1px solid #b18447;
    padding-top: 0.6rem;
}

.campaign-guide-steps button {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
    gap: 0.55rem;
    width: 100%;
    min-height: 2.75rem;
    padding: 0.25rem 0.55rem;
    border: 1px solid transparent;
    border-radius: 0.35rem;
    cursor: pointer;
    text-align: start;
}

.campaign-guide-steps button:is(:hover:not(:disabled), [aria-current='step']) {
    border-color: #b18447;
    background: #fff3d8;
}

.campaign-guide-steps button:disabled {
    cursor: default;
    color: #644a2e;
}

.campaign-guide-number {
    display: grid;
    place-items: center;
    width: 1.5rem;
    height: 1.5rem;
    border: 1px solid #b18447;
    border-radius: 50%;
}

.campaign-guide-check {
    color: #365431;
}

.campaign-guide-check svg {
    width: 1.1rem;
    height: 1.1rem;
}
</style>
