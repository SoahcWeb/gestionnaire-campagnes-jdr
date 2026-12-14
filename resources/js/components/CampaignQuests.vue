<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    generateQuest,
    storeQuest,
    updateQuest,
} from '@/actions/App/Http/Controllers/CampaignController';

type Quest = {
    id: number;
    title: string;
    summary: string | null;
    status: 'proposed' | 'saved';
};

type QuestDraft = {
    title: string;
    summary: string;
    status: 'proposed';
};

const props = defineProps<{
    campaignId: number;
    quests: Quest[];
    canGenerate: boolean;
    canUpdate: boolean;
    generationEnabled: boolean;
    questDraft: QuestDraft | null;
}>();

const generatedDraft = ref<QuestDraft | null>(props.questDraft);

watch(
    () => props.questDraft,
    (draft) => {
        generatedDraft.value = draft ? { ...draft } : null;
    },
);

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
                <Form
                    v-if="canUpdate"
                    :action="
                        updateQuest.url({
                            campaign: campaignId,
                            quest: quest.id,
                        })
                    "
                    method="put"
                    class="grid gap-4"
                    :options="{ preserveScroll: true }"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label :for="'quest-title-' + quest.id"
                            >Titre de la quête</Label
                        >
                        <Input
                            :id="'quest-title-' + quest.id"
                            name="title"
                            :default-value="quest.title"
                            :aria-invalid="!!errors.title"
                            required
                            maxlength="255"
                        />
                        <InputError
                            :id="'quest-title-error-' + quest.id"
                            :message="errors.title"
                        />
                    </div>
                    <div class="grid gap-2">
                        <Label :for="'quest-summary-' + quest.id">Résumé</Label>
                        <textarea
                            :id="'quest-summary-' + quest.id"
                            name="summary"
                            :value="quest.summary ?? ''"
                            rows="4"
                            maxlength="10000"
                            class="chronicles-textarea"
                        />
                        <InputError
                            :id="'quest-summary-error-' + quest.id"
                            :message="errors.summary"
                        />
                    </div>
                    <Button type="submit" :disabled="processing"
                        >Modifier la quête</Button
                    >
                </Form>
                <template v-else>
                    <h3>{{ quest.title }}</h3>
                    <p
                        v-if="quest.summary"
                        class="mt-1 whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ quest.summary }}
                    </p>
                </template>
            </li>
        </ul>
    </section>

    <section
        v-if="canGenerate"
        class="chronicles-card"
        aria-labelledby="quest-generation"
    >
        <h2 id="quest-generation">Générer une quête</h2>
        <p
            v-if="!generationEnabled"
            id="quest-generation-status"
            class="chronicles-notice mt-3"
        >
            La génération IA reste désactivée en attente de validation du
            budget.
        </p>
        <Form
            :action="generateQuest.url(campaignId)"
            method="post"
            class="mt-5 grid gap-4"
            :options="{ preserveScroll: true }"
            v-slot="{ errors, processing }"
        >
            <p
                v-if="errors.generation"
                role="alert"
                class="text-sm text-red-700"
            >
                {{ errors.generation }}
            </p>
            <div class="grid gap-2">
                <Label for="quest-objective">Objectif (requis)</Label>
                <Input
                    id="quest-objective"
                    name="objective"
                    required
                    maxlength="1000"
                    :aria-invalid="!!errors.objective"
                />
                <InputError
                    id="quest-objective-error"
                    :message="errors.objective"
                />
            </div>
            <div class="grid gap-2">
                <Label for="quest-context">Contexte (facultatif)</Label>
                <textarea
                    id="quest-context"
                    name="context"
                    rows="4"
                    maxlength="5000"
                    class="chronicles-textarea"
                    :aria-invalid="!!errors.context"
                />
                <InputError
                    id="quest-context-error"
                    :message="errors.context"
                />
            </div>
            <div>
                <Button
                    type="submit"
                    :disabled="processing || !generationEnabled"
                    :aria-describedby="
                        generationEnabled
                            ? undefined
                            : 'quest-generation-status'
                    "
                    >Générer un brouillon</Button
                >
            </div>
        </Form>
    </section>

    <section
        v-if="canGenerate"
        class="chronicles-card"
        aria-labelledby="quest-drafts"
    >
        <h2 id="quest-drafts">Brouillons de quête</h2>
        <p
            v-if="!drafts.length && !generatedDraft"
            class="chronicles-empty mt-4"
        >
            Aucun brouillon disponible.
        </p>
        <ul v-else class="mt-4 divide-y">
            <li v-for="draft in drafts" :key="draft.id" class="py-4">
                <Form
                    v-if="canUpdate"
                    :action="
                        updateQuest.url({
                            campaign: campaignId,
                            quest: draft.id,
                        })
                    "
                    method="put"
                    class="grid gap-4"
                    :options="{ preserveScroll: true }"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label :for="'draft-title-' + draft.id"
                            >Titre du brouillon</Label
                        >
                        <Input
                            :id="'draft-title-' + draft.id"
                            name="title"
                            :default-value="draft.title"
                            required
                            maxlength="255"
                        />
                        <InputError :message="errors.title" />
                    </div>
                    <div class="grid gap-2">
                        <Label :for="'draft-summary-' + draft.id"
                            >Résumé du brouillon</Label
                        >
                        <textarea
                            :id="'draft-summary-' + draft.id"
                            name="summary"
                            :value="draft.summary ?? ''"
                            rows="4"
                            maxlength="10000"
                            class="chronicles-textarea"
                        />
                        <InputError :message="errors.summary" />
                    </div>
                    <Button type="submit" :disabled="processing"
                        >Modifier le brouillon</Button
                    >
                </Form>
                <template v-else>
                    <h3>{{ draft.title }}</h3>
                    <p class="mt-1 whitespace-pre-wrap text-muted-foreground">
                        {{ draft.summary }}
                    </p>
                </template>
            </li>
        </ul>

        <div v-if="generatedDraft" class="mt-4 border-t pt-4">
            <Form
                :action="storeQuest.url(campaignId)"
                method="post"
                class="grid gap-4"
                :options="{ preserveScroll: true }"
                @success="generatedDraft = null"
                v-slot="{ errors, processing }"
            >
                <p
                    data-ai-generated="true"
                    class="text-sm text-muted-foreground"
                >
                    Brouillon proposé par l’IA : relisez et modifiez-le avant de
                    l’enregistrer.
                </p>
                <h3>{{ generatedDraft.title }}</h3>
                <div class="grid gap-2">
                    <Label for="generated-quest-title"
                        >Titre du brouillon</Label
                    >
                    <Input
                        id="generated-quest-title"
                        name="title"
                        :default-value="generatedDraft.title"
                        required
                        maxlength="255"
                    />
                    <InputError :message="errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label for="generated-quest-summary"
                        >Résumé du brouillon</Label
                    >
                    <textarea
                        id="generated-quest-summary"
                        name="summary"
                        :value="generatedDraft.summary"
                        rows="4"
                        maxlength="10000"
                        class="chronicles-textarea"
                    />
                    <InputError :message="errors.summary" />
                </div>
                <Button type="submit" :disabled="processing"
                    >Enregistrer la quête</Button
                >
            </Form>
        </div>
    </section>
</template>
