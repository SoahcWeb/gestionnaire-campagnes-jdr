<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { generateQuest } from '@/actions/App/Http/Controllers/CampaignController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { QuestDetails } from '@/types/campaign';

type Quest = {
    id: number;
    title: string;
    summary: string | null;
    status: 'proposed' | 'saved';
    save_url?: string;
    update_url?: string;
    details?: QuestDetails | null;
};

type QuestDraft = {
    title: string;
    summary: string;
    status: 'proposed';
};

const props = defineProps<{
    campaignId: number;
    quests: Quest[];
    createUrl: string | null;
    gameType?: string | null;
    places: { id: number; name: string }[];
    characters: { id: number; name: string }[];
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
const forms = computed(() => [
    ...(props.createUrl ? [{ action: props.createUrl, draft: null }] : []),
    ...props.quests.flatMap((quest) =>
        quest.save_url ? [{ action: quest.save_url, draft: quest }] : [],
    ),
]);
const questTypes = [
    { value: 'investigation', label: 'Enquête' },
    { value: 'exploration', label: 'Exploration' },
    { value: 'social', label: 'Interaction sociale' },
    { value: 'combat', label: 'Combat' },
    { value: 'infiltration', label: 'Infiltration' },
    { value: 'survival', label: 'Survie' },
    { value: 'other', label: 'Autre' },
];
const textFields = [
    { key: 'description', label: 'Description détaillée', rows: 4 },
    { key: 'objective', label: 'Objectif principal', rows: 2 },
    { key: 'secondary_objectives', label: 'Objectifs secondaires', rows: 2 },
    { key: 'duration', label: 'Durée estimée', rows: 1 },
    { key: 'difficulty', label: 'Difficulté', rows: 1 },
    { key: 'mood', label: 'Ambiance', rows: 1 },
    { key: 'rewards', label: 'Récompenses', rows: 2 },
    { key: 'consequences', label: 'Conséquences possibles', rows: 2 },
    {
        key: 'private_notes',
        label: 'Informations réservées au maître de jeu',
        rows: 3,
    },
] as const;
const relatedFields = computed(() => [
    { key: 'place_ids' as const, label: 'Lieux liés', options: props.places },
    {
        key: 'character_ids' as const,
        label: 'Personnages et PNJ liés',
        options: props.characters,
    },
    {
        key: 'quest_ids' as const,
        label: 'Quêtes liées',
        options: props.quests.map(({ id, title }) => ({ id, name: title })),
    },
]);

function relatedNames(quest: Quest) {
    return relatedFields.value.flatMap(({ key, label, options }) => {
        const selected = options.filter(({ id }) =>
            quest.details?.[key]?.map(Number).includes(id),
        );

        return selected.length
            ? [{ label, names: selected.map(({ name }) => name).join(', ') }]
            : [];
    });
}
</script>

<template>
    <div class="grid gap-4">
        <section class="chronicles-card scroll-mt-4" aria-labelledby="quetes">
            <h2 id="quetes" tabindex="-1">Quêtes</h2>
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
                        v-if="quest.update_url"
                        :action="quest.update_url"
                        method="put"
                        class="grid gap-3"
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
                                required
                                maxlength="255"
                                :aria-invalid="!!errors.title"
                            />
                            <InputError :message="errors.title" />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="'quest-summary-' + quest.id"
                                >Résumé joueur sans secrets</Label
                            >
                            <textarea
                                :id="'quest-summary-' + quest.id"
                                name="summary"
                                :value="quest.summary ?? ''"
                                rows="3"
                                maxlength="10000"
                                class="chronicles-textarea"
                                :aria-invalid="!!errors.summary"
                            />
                            <InputError :message="errors.summary" />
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
                    <details v-if="quest.details" class="mt-2">
                        <summary class="cursor-pointer">
                            Détails de la quête
                        </summary>
                        <dl class="mt-2 grid gap-2">
                            <template v-if="quest.details.type">
                                <dt class="font-semibold">Type de quête</dt>
                                <dd>
                                    {{
                                        questTypes.find(
                                            ({ value }) =>
                                                value === quest.details?.type,
                                        )?.label
                                    }}
                                </dd>
                            </template>
                            <template
                                v-for="field in textFields"
                                :key="field.key"
                            >
                                <template v-if="quest.details[field.key]">
                                    <dt class="font-semibold">
                                        {{ field.label }}
                                    </dt>
                                    <dd class="whitespace-pre-wrap">
                                        {{ quest.details[field.key] }}
                                    </dd>
                                </template>
                            </template>
                            <template v-if="quest.details.start_place_id">
                                <dt class="font-semibold">Lieu de départ</dt>
                                <dd>
                                    {{
                                        places.find(
                                            ({ id }) =>
                                                id ===
                                                Number(
                                                    quest.details
                                                        ?.start_place_id,
                                                ),
                                        )?.name
                                    }}
                                </dd>
                            </template>
                            <template
                                v-for="{ label, names } in relatedNames(quest)"
                                :key="label"
                            >
                                <dt class="font-semibold">{{ label }}</dt>
                                <dd>{{ names }}</dd>
                            </template>
                        </dl>
                    </details>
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
                    <InputError :message="errors.objective" />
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
                    <InputError :message="errors.context" />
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

        <section v-if="canGenerate" class="chronicles-card">
            <h2>Brouillons de quête</h2>
            <p
                v-if="
                    !quests.some((quest) => quest.status === 'proposed') &&
                    !generatedDraft
                "
                class="chronicles-empty mt-4"
            >
                Aucun brouillon disponible.
            </p>
            <ul v-else class="mt-4 divide-y">
                <li
                    v-for="draft in quests.filter(
                        (quest) => quest.status === 'proposed',
                    )"
                    :key="draft.id"
                    class="py-4"
                >
                    <h3>{{ draft.title }}</h3>
                    <p
                        v-if="draft.summary"
                        class="mt-1 whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ draft.summary }}
                    </p>
                </li>
            </ul>
            <div v-if="generatedDraft && createUrl" class="mt-4 border-t pt-4">
                <Form
                    :action="createUrl"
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
                        Brouillon proposé par l’IA : relisez et modifiez-le
                        avant de l’enregistrer.
                    </p>
                    <div class="grid gap-2">
                        <Label for="generated-quest-title"
                            >Titre de la quête</Label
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
                            >Résumé joueur sans secrets</Label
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
                    <input type="hidden" name="status" value="saved" />
                    <Button type="submit" :disabled="processing"
                        >Enregistrer la quête</Button
                    >
                </Form>
            </div>
        </section>

        <section v-if="forms.length && canUpdate" class="chronicles-card">
            <p v-if="gameType" class="text-sm">
                Système de jeu : {{ gameType }}
            </p>
            <Form
                v-for="{ action, draft } in forms"
                :key="action"
                :action="action"
                :method="draft ? 'put' : 'post'"
                :error-bag="draft ? 'quest-' + draft.id : 'quest'"
                :options="{ preserveScroll: true }"
                :reset-on-success="!draft"
                class="grid gap-3 border-t pt-4"
                v-slot="{ errors, processing }"
            >
                <h3>{{ draft ? 'Brouillon de quête' : 'Nouvelle quête' }}</h3>
                <div class="grid gap-2">
                    <Label :for="'quest-title-' + (draft?.id ?? 'new')"
                        >Titre</Label
                    >
                    <Input
                        :id="'quest-title-' + (draft?.id ?? 'new')"
                        name="title"
                        :default-value="draft?.title"
                        required
                        maxlength="255"
                        :aria-invalid="!!errors.title"
                    />
                    <InputError :message="errors.title" />
                </div>
                <div class="grid gap-2">
                    <Label :for="'quest-summary-' + (draft?.id ?? 'new')"
                        >Résumé joueur sans secrets</Label
                    >
                    <textarea
                        :id="'quest-summary-' + (draft?.id ?? 'new')"
                        name="summary"
                        :value="draft?.summary ?? ''"
                        rows="3"
                        maxlength="10000"
                        class="chronicles-textarea"
                        :aria-invalid="!!errors.summary"
                    />
                    <InputError :message="errors.summary" />
                </div>
                <div class="grid gap-2">
                    <Label :for="`quest-type-${draft?.id ?? 'new'}`"
                        >Type de quête</Label
                    >
                    <select
                        :id="`quest-type-${draft?.id ?? 'new'}`"
                        name="details[type]"
                        class="chronicles-textarea"
                        :value="draft?.details?.type ?? ''"
                        :aria-invalid="!!errors['details.type']"
                    >
                        <option value="">Choisir un type</option>
                        <option
                            v-for="type in questTypes"
                            :key="type.value"
                            :value="type.value"
                        >
                            {{ type.label }}
                        </option>
                    </select>
                    <InputError :message="errors['details.type']" />
                </div>
                <div
                    v-for="field in textFields"
                    :key="field.key"
                    class="grid gap-2"
                >
                    <Label :for="`quest-${field.key}-${draft?.id ?? 'new'}`">{{
                        field.label
                    }}</Label>
                    <textarea
                        :id="`quest-${field.key}-${draft?.id ?? 'new'}`"
                        :name="`details[${field.key}]`"
                        :value="draft?.details?.[field.key] ?? ''"
                        :rows="field.rows"
                        maxlength="10000"
                        class="chronicles-textarea"
                        :aria-invalid="!!errors[`details.${field.key}`]"
                    />
                    <InputError :message="errors[`details.${field.key}`]" />
                </div>
                <div class="grid gap-2">
                    <Label :for="`quest-start-${draft?.id ?? 'new'}`"
                        >Lieu de départ</Label
                    >
                    <select
                        :id="`quest-start-${draft?.id ?? 'new'}`"
                        name="details[start_place_id]"
                        :value="draft?.details?.start_place_id ?? ''"
                        :aria-invalid="!!errors['details.start_place_id']"
                        class="chronicles-textarea"
                    >
                        <option value="">Aucun lieu sélectionné</option>
                        <option
                            v-for="place in places"
                            :key="place.id"
                            :value="place.id"
                        >
                            {{ place.name }}
                        </option>
                    </select>
                    <InputError :message="errors['details.start_place_id']" />
                </div>
                <fieldset
                    v-for="field in relatedFields"
                    :key="field.key"
                    class="grid gap-2"
                >
                    <legend>{{ field.label }}</legend>
                    <p
                        v-if="!field.options.length"
                        class="text-sm text-muted-foreground"
                    >
                        Aucun élément disponible.
                    </p>
                    <label
                        v-for="option in field.options.filter(
                            ({ id }) =>
                                field.key !== 'quest_ids' || id !== draft?.id,
                        )"
                        :key="option.id"
                        class="flex items-center gap-2"
                    >
                        <input
                            type="checkbox"
                            :name="`details[${field.key}][]`"
                            :value="option.id"
                            :checked="
                                draft?.details?.[field.key]
                                    ?.map(Number)
                                    .includes(option.id)
                            "
                        />
                        {{ option.name }}
                    </label>
                </fieldset>
                <div class="grid gap-2">
                    <Label :for="`quest-status-${draft?.id ?? 'new'}`"
                        >Statut</Label
                    >
                    <select
                        :id="`quest-status-${draft?.id ?? 'new'}`"
                        name="status"
                        class="chronicles-textarea"
                        :value="draft?.status ?? 'proposed'"
                        :aria-invalid="!!errors.status"
                    >
                        <option value="proposed">
                            Brouillon (maître de jeu)
                        </option>
                        <option value="saved">
                            Publiée (visible aux joueurs)
                        </option>
                    </select>
                    <InputError :message="errors.status" />
                </div>
                <div>
                    <Button type="submit" :disabled="processing"
                        >Enregistrer la quête</Button
                    >
                </div>
            </Form>
        </section>
    </div>
</template>
