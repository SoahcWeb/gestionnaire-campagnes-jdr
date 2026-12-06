<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Quest = {
    id: number;
    title: string;
    summary: string | null;
    status: 'proposed' | 'saved';
};

const props = defineProps<{
    quests: Quest[];
    canGenerate: boolean;
}>();

const history = computed(() =>
    props.quests.filter((quest) => quest.status === 'saved'),
);
const drafts = computed(() =>
    props.quests.filter((quest) => quest.status === 'proposed'),
);
</script>

<template>
    <section class="chronicles-card" aria-labelledby="quest-history">
        <h2 id="quest-history">Historique des quêtes</h2>
        <p v-if="!history.length" class="chronicles-empty mt-4">
            Aucune quête enregistrée pour cette campagne.
        </p>
        <ul v-else class="mt-4 divide-y">
            <li
                v-for="quest in history"
                :key="quest.id"
                class="py-4 wrap-anywhere"
            >
                <h3>{{ quest.title }}</h3>
                <p
                    v-if="quest.summary"
                    class="mt-1 whitespace-pre-wrap text-muted-foreground"
                >
                    {{ quest.summary }}
                </p>
            </li>
        </ul>
    </section>

    <section
        v-if="canGenerate"
        class="chronicles-card"
        aria-labelledby="quest-generation"
    >
        <h2 id="quest-generation">Générer une quête</h2>
        <p id="quest-generation-status" class="chronicles-notice mt-3">
            La génération IA est actuellement indisponible.
        </p>
        <form class="mt-5 grid gap-4" @submit.prevent>
            <div class="grid gap-2">
                <Label for="quest-objective">Objectif (requis)</Label>
                <Input id="quest-objective" name="objective" required />
            </div>
            <div class="grid gap-2">
                <Label for="quest-context">Contexte (requis)</Label>
                <textarea
                    id="quest-context"
                    name="context"
                    rows="4"
                    required
                    class="chronicles-textarea"
                />
            </div>
            <div>
                <Button
                    type="submit"
                    disabled
                    aria-describedby="quest-generation-status"
                    >Générer un brouillon</Button
                >
            </div>
        </form>
    </section>

    <section
        v-if="canGenerate"
        class="chronicles-card"
        aria-labelledby="quest-drafts"
    >
        <h2 id="quest-drafts">Brouillons de quête</h2>
        <p id="quest-save-status" class="chronicles-notice mt-3">
            L’enregistrement est indisponible. Les modifications de brouillon
            restent sur cette page jusqu’à son rechargement.
        </p>
        <p v-if="!drafts.length" class="chronicles-empty mt-4">
            Aucun brouillon disponible.
        </p>
        <ul v-else class="mt-4 divide-y">
            <li v-for="draft in drafts" :key="draft.id" class="py-4">
                <form class="grid gap-4" @submit.prevent>
                    <div class="grid gap-2">
                        <Label :for="'quest-title-' + draft.id"
                            >Titre du brouillon</Label
                        >
                        <Input
                            :id="'quest-title-' + draft.id"
                            name="title"
                            :default-value="draft.title"
                            required
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label :for="'quest-summary-' + draft.id"
                            >Résumé du brouillon</Label
                        >
                        <textarea
                            :id="'quest-summary-' + draft.id"
                            name="summary"
                            :value="draft.summary ?? ''"
                            rows="4"
                            class="chronicles-textarea"
                        />
                    </div>
                    <div>
                        <Button
                            type="submit"
                            disabled
                            aria-describedby="quest-save-status"
                            >Enregistrer la quête</Button
                        >
                    </div>
                </form>
            </li>
        </ul>
    </section>
</template>
