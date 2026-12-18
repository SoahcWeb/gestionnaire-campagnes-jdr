<script setup lang="ts">
import { Feather, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    kind: 'place' | 'quest';
    artwork?: string;
    manualOnly?: boolean;
}>();
defineEmits<{ select: [mode: 'manual' | 'ai'] }>();

const methods = computed(
    () =>
        [
            {
                mode: 'manual',
                asset: 'creation-manuelle',
                icon: Feather,
                title: 'Création manuelle',
                description: `Renseignez vous-même les informations ${props.kind === 'place' ? 'du lieu' : 'de la quête'}.`,
                action: 'Créer manuellement',
            },
            {
                mode: 'ai',
                asset: 'generation-ia',
                icon: Sparkles,
                title: 'Générer avec l’IA',
                description:
                    'Décrivez votre idée et obtenez une proposition adaptée à votre campagne.',
                action: 'Utiliser l’IA',
            },
        ] as const,
);
const visibleMethods = computed(() =>
    props.manualOnly ? methods.value.slice(0, 1) : methods.value,
);
</script>

<template>
    <div class="place-methods mt-4 grid gap-3">
        <article
            v-for="method in visibleMethods"
            :key="method.mode"
            class="place-method"
            :class="{
                'place-method--illustrated': artwork,
                'place-method--quest': kind === 'quest',
            }"
            :style="
                artwork
                    ? {
                          backgroundImage: `url(/images/campaigns/places/backgrounds/bg-${method.asset}-${artwork}.${artwork === 'starwars' ? 'webp' : 'png'})`,
                      }
                    : undefined
            "
        >
            <div class="place-method-emblem">
                <img
                    v-if="artwork"
                    :src="`/images/campaigns/places/emblems/embleme-${method.asset}-${artwork}.png`"
                    alt=""
                />
                <component :is="method.icon" v-else aria-hidden="true" />
            </div>
            <h3>{{ method.title }}</h3>
            <p>{{ method.description }}</p>
            <Button
                type="button"
                class="place-primary"
                @click="$emit('select', method.mode)"
                >{{ method.action }}</Button
            >
        </article>
    </div>
</template>

<style scoped>
.place-method {
    display: grid;
    grid-template-rows: auto auto 1fr auto;
    justify-items: center;
    align-items: start;
    gap: 0.6rem;
    min-width: 0;
    padding: 1rem 1rem clamp(2.75rem, 6cqi, 4rem);
    border: 1px solid var(--campaign-border);
    border-radius: 1rem;
    background-clip: padding-box;
    background-color: var(--campaign-surface);
    text-align: center;
}

.place-method--illustrated {
    border-color: transparent;
    background-position: center;
    background-repeat: no-repeat;
    background-size: 100% 100%;
}

.place-method--quest {
    background-size: cover;
}

.place-method h3 {
    font-size: clamp(1.35rem, 3.75cqi, 2.2rem);
}

.place-method p {
    max-width: 32ch;
    line-height: 1.4;
}

.place-method .place-primary {
    max-width: 100%;
    height: auto;
    white-space: normal;
}

.place-method-emblem {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: clamp(0.35rem, 1.5cqi, 0.85rem);
    width: 100%;
}

.place-method-emblem::before,
.place-method-emblem::after {
    flex: 1;
    max-width: 5rem;
    border-block-start: 1px solid var(--campaign-border);
    content: '';
}

.place-method-emblem img {
    width: clamp(4.5rem, 11cqi, 6.5rem);
    aspect-ratio: 1;
    object-fit: contain;
}

@container campaign-editor (min-width: 31rem) {
    .place-methods {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .place-method {
        min-height: 34cqi;
    }
}
</style>
