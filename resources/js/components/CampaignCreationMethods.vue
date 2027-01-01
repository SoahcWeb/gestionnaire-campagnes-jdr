<script setup lang="ts">
import { Feather, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { proposedGenerationCredits } from '@/lib/pricing';

const props = defineProps<{
    kind: 'campaign' | 'place' | 'quest';
    artwork?: string;
    manualOnly?: boolean;
    selectedMode?: 'manual' | 'ai';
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
                description: `Renseignez vous-même les informations ${props.kind === 'place' ? 'du lieu' : props.kind === 'quest' ? 'de la quête' : 'de la campagne'}.`,
                action: 'Créer manuellement',
            },
            {
                mode: 'ai',
                asset: 'generation-ia',
                icon: Sparkles,
                title:
                    props.kind === 'campaign'
                        ? 'Création avec l’IA'
                        : 'Générer avec l’IA',
                description:
                    props.kind === 'campaign'
                        ? 'Décrivez votre univers, puis générez une proposition que vous pourrez modifier.'
                        : 'Décrivez votre idée et obtenez une proposition adaptée à votre campagne.',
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
                'place-method--campaign': kind === 'campaign',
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
            <div class="place-method-copy">
                <p>{{ method.description }}</p>
                <p v-if="kind === 'campaign' && method.mode === 'ai'">
                    <strong
                        >{{
                            proposedGenerationCredits.campaign
                        }}
                        crédits</strong
                    >
                    proposés par génération
                </p>
            </div>
            <Button
                type="button"
                class="place-primary"
                :aria-pressed="
                    selectedMode ? selectedMode === method.mode : undefined
                "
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

.place-method-copy {
    display: grid;
    gap: 0.5rem;
}

.place-method--campaign button {
    align-self: end;
}

.place-method--campaign p strong {
    color: #704712;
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

    .place-method--campaign {
        min-height: 0;
    }
}
</style>
