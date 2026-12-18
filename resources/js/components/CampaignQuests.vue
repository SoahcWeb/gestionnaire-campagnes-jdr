<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CampaignCreationMethods from '@/components/CampaignCreationMethods.vue';
import CampaignGenerationForm from '@/components/CampaignGenerationForm.vue';
import CampaignQuestStrip from '@/components/CampaignQuestStrip.vue';
import InputError from '@/components/InputError.vue';
import QuestImageFields from '@/components/QuestImageFields.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCampaignGeneration } from '@/lib/campaignGeneration';
import { campaignEntryUrl } from '@/lib/campaignNavigation';
import type {
    CampaignQuestPreview,
    QuestDetails,
    QuestImageSettings,
} from '@/types/campaign';

type Quest = CampaignQuestPreview & {
    summary: string | null;
    save_url?: string;
    image_update_url?: string;
    details?: QuestDetails | null;
    image_settings?: QuestImageSettings | null;
};

const props = defineProps<{
    campaignId: number;
    questId?: number;
    artwork?: string;
    quests: Quest[];
    createUrl: string | null;
    generateUrl: string | null;
    defaultImage: string;
    panelFrame?: string;
    places: { id: number; name: string }[];
    characters: { id: number; name: string }[];
}>();

type QuestProposal = Pick<Quest, 'title' | 'summary' | 'details'>;

const creationMode = ref<'choice' | 'manual' | 'ai'>('choice');
const saving = ref(false);
const { proposal, revision, busy, error, generate, clear } =
    useCampaignGeneration<QuestProposal>();

function cancelGeneration(mode: 'choice' | 'manual' = 'manual') {
    if (
        proposal.value &&
        !window.confirm('Abandonner la proposition de quête ?')
    )
        return;
    clear();
    creationMode.value = mode;
}

function selectCreationMode(mode: 'manual' | 'ai') {
    creationMode.value = mode;
}
const newImageFieldsKey = ref(0);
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

const selectedQuest = computed(() =>
    props.quests.find(({ id }) => id === props.questId),
);
const startPlace = computed(() =>
    props.places.find(
        ({ id }) => id === Number(selectedQuest.value?.details?.start_place_id),
    ),
);
const selectedRelations = computed(() =>
    relatedFields.value.map(({ key, label, options }) => ({
        key,
        label,
        options: options.filter(({ id }) =>
            selectedQuest.value?.details?.[key]?.some(
                (entry) => Number(entry) === id,
            ),
        ),
    })),
);
const forms = computed(() => [
    ...(props.createUrl && !props.questId
        ? [{ action: props.createUrl, draft: null }]
        : []),
    ...props.quests.flatMap((quest) =>
        quest.save_url && (!props.questId || props.questId === quest.id)
            ? [{ action: quest.save_url, draft: quest }]
            : [],
    ),
]);
</script>

<template>
    <section
        v-if="selectedQuest"
        class="chronicles-card grid gap-4"
        aria-labelledby="campaign-quest-detail"
        :style="{ borderImageSource: panelFrame }"
    >
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="campaign-quest-detail">Fiche de la quête</h2>
            <span
                class="campaign-badge"
                :data-tone="
                    selectedQuest.status === 'proposed' ? 'private' : 'shared'
                "
            >
                {{
                    selectedQuest.status === 'proposed'
                        ? 'Brouillon'
                        : 'Publiée'
                }}
            </span>
        </div>
        <img
            :src="selectedQuest.image_url ?? defaultImage"
            alt=""
            class="max-h-80 max-w-full rounded object-contain"
        />
        <details
            v-if="selectedQuest.image_update_url"
            class="rounded-md border p-3"
        >
            <summary class="cursor-pointer">
                Modifier l’image de la quête
            </summary>
            <Form
                :action="selectedQuest.image_update_url"
                method="post"
                :error-bag="`quest-${selectedQuest.id}`"
                :options="{ preserveScroll: true }"
                class="mt-3 grid gap-2"
                v-slot="{ errors, processing }"
            >
                <input type="hidden" name="_method" value="PUT" />
                <QuestImageFields
                    :key="selectedQuest.image_url ?? selectedQuest.id"
                    :campaign-id="campaignId"
                    :quest-id="selectedQuest.id"
                    :id-prefix="`quest-image-${selectedQuest.id}`"
                    :default-image="defaultImage"
                    :image-url="
                        selectedQuest.image_settings?.mode === 'upload'
                            ? selectedQuest.image_url
                            : undefined
                    "
                    :settings="selectedQuest.image_settings"
                    :errors="errors"
                    replacement
                />
                <Button
                    type="submit"
                    class="justify-self-start"
                    :disabled="processing"
                    >Enregistrer l’image</Button
                >
            </Form>
        </details>
        <p v-if="selectedQuest.summary" class="whitespace-pre-wrap">
            {{ selectedQuest.summary }}
        </p>
        <template v-if="selectedQuest.details">
            <section
                class="grid gap-3 border-t pt-4"
                aria-labelledby="quest-private-heading"
            >
                <h3 id="quest-private-heading">Réservé au maître de jeu</h3>
                <p v-if="selectedQuest.details.type">
                    <strong>Type de quête</strong>
                    {{
                        questTypes.find(
                            ({ value }) =>
                                value === selectedQuest?.details?.type,
                        )?.label
                    }}
                </p>
                <template v-for="field in textFields" :key="field.key">
                    <div v-if="selectedQuest.details[field.key]">
                        <h4 class="font-semibold">{{ field.label }}</h4>
                        <p class="whitespace-pre-wrap">
                            {{ selectedQuest.details[field.key] }}
                        </p>
                    </div>
                </template>
                <div v-if="startPlace">
                    <h4 class="font-semibold">Lieu de départ</h4>
                    <Link
                        :href="
                            campaignEntryUrl(
                                'places',
                                campaignId,
                                startPlace.id,
                            )
                        "
                        class="underline"
                        >{{ startPlace.name }}</Link
                    >
                </div>
                <template
                    v-for="relation in selectedRelations"
                    :key="relation.key"
                >
                    <div v-if="relation.options.length">
                        <h4 class="font-semibold">{{ relation.label }}</h4>
                        <ul class="list-inside list-disc">
                            <li
                                v-for="option in relation.options"
                                :key="option.id"
                            >
                                <Link
                                    v-if="relation.key !== 'character_ids'"
                                    :href="
                                        campaignEntryUrl(
                                            relation.key === 'place_ids'
                                                ? 'places'
                                                : 'quests',
                                            campaignId,
                                            option.id,
                                        )
                                    "
                                    class="underline"
                                    >{{ option.name }}</Link
                                >
                                <span v-else>{{ option.name }}</span>
                            </li>
                        </ul>
                    </div>
                </template>
            </section>
        </template>
    </section>

    <section
        v-for="{ action, draft } in forms"
        :key="action"
        class="chronicles-card"
        :class="{
            'quest-creation-card campaign-entry-editor': !draft,
            'quest-draft-card': draft && !questId,
        }"
        :aria-labelledby="`quest-form-${draft?.id ?? 'new'}`"
        :data-entry-form-active="
            (!draft && creationMode !== 'choice') || undefined
        "
        :style="{ borderImageSource: panelFrame }"
    >
        <div class="flex flex-wrap items-center gap-3">
            <h2
                :id="`quest-form-${draft?.id ?? 'new'}`"
                :class="{ 'grow text-center': !draft }"
            >
                {{ draft ? 'Brouillon de quête' : 'Créer une quête' }}
            </h2>
            <Button
                v-if="!draft && creationMode !== 'choice'"
                type="button"
                class="place-primary ml-auto"
                :disabled="saving"
                @click="cancelGeneration('choice')"
                >Changer de méthode</Button
            >
        </div>
        <div v-if="!draft" class="mt-4 grid gap-2">
            <CampaignCreationMethods
                v-if="creationMode === 'choice'"
                kind="quest"
                :artwork="artwork"
                :manual-only="!generateUrl"
                @select="selectCreationMode"
            />
            <CampaignGenerationForm
                v-show="creationMode === 'ai'"
                kind="quest"
                :characters="characters"
                :busy="busy"
                :disabled="saving"
                :error="error"
                :has-proposal="!!proposal"
                @generate="generate(generateUrl, $event)"
            />
            <Button
                v-if="creationMode === 'ai' && !proposal"
                type="button"
                variant="outline"
                class="justify-self-start"
                @click="cancelGeneration()"
                >Annuler</Button
            >
        </div>
        <Form
            v-show="
                draft ||
                creationMode === 'manual' ||
                (creationMode === 'ai' && proposal)
            "
            :key="draft?.id ?? revision"
            @start="!draft && (saving = true)"
            @finish="!draft && (saving = false)"
            :action="action"
            method="post"
            :error-bag="draft ? 'quest-' + draft.id : 'quest'"
            :options="{ preserveScroll: true }"
            :reset-on-success="!draft"
            @success="
                () => {
                    if (!draft) newImageFieldsKey++;
                }
            "
            class="mt-4 grid gap-3"
            :class="{ 'quest-creation-form': !draft }"
            v-slot="{ errors, processing }"
        >
            <input v-if="draft" type="hidden" name="_method" value="PUT" />
            <div class="grid gap-2">
                <Label :for="'quest-title-' + (draft?.id ?? 'new')"
                    >Titre</Label
                >
                <Input
                    :id="'quest-title-' + (draft?.id ?? 'new')"
                    name="title"
                    :default-value="(draft ?? proposal)?.title"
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
                    :value="(draft ?? proposal)?.summary ?? ''"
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
                    :value="(draft ?? proposal)?.details?.type ?? ''"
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
                    :value="(draft ?? proposal)?.details?.[field.key] ?? ''"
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
                    :value="(draft ?? proposal)?.details?.start_place_id ?? ''"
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
                    v-if="
                        !field.options.some(
                            ({ id }) =>
                                field.key !== 'quest_ids' || id !== draft?.id,
                        )
                    "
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
                            (draft ?? proposal)?.details?.[field.key]
                                ?.map(Number)
                                .includes(option.id)
                        "
                    />
                    {{ option.name }}
                </label>
                <InputError
                    v-for="(message, path) in errors"
                    v-show="
                        String(path) === `details.${field.key}` ||
                        String(path).startsWith(`details.${field.key}.`)
                    "
                    :key="path"
                    :message="message"
                />
            </fieldset>
            <div class="grid gap-2">
                <Label :for="`quest-status-${draft?.id ?? 'new'}`"
                    >Statut</Label
                >
                <select
                    :id="`quest-status-${draft?.id ?? 'new'}`"
                    name="status"
                    class="chronicles-textarea"
                    :aria-invalid="!!errors.status"
                >
                    <option value="proposed">Brouillon (maître de jeu)</option>
                    <option value="saved">Publiée (visible aux joueurs)</option>
                </select>
                <InputError :message="errors.status" />
            </div>
            <QuestImageFields
                :campaign-id="campaignId"
                :quest-id="draft?.id"
                class="quest-form-wide"
                :key="
                    draft
                        ? (draft.image_url ??
                          draft.image_settings?.mode ??
                          'default')
                        : newImageFieldsKey
                "
                :id-prefix="`quest-${draft?.id ?? 'new'}`"
                :default-image="
                    draft?.image_settings?.mode === 'default'
                        ? (draft.image_url ?? defaultImage)
                        : defaultImage
                "
                :image-url="
                    draft?.image_settings?.mode === 'upload'
                        ? draft.image_url
                        : undefined
                "
                :settings="draft?.image_settings"
                :errors="errors"
            />
            <div class="quest-form-wide flex flex-wrap gap-2">
                <Button
                    v-if="!draft && proposal"
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    @click="cancelGeneration()"
                    >Annuler</Button
                >
                <Button
                    type="submit"
                    :class="{ 'place-primary': !draft }"
                    :disabled="processing || (!draft && busy)"
                    >Enregistrer la quête</Button
                >
            </div>
        </Form>
    </section>

    <section
        v-if="!selectedQuest"
        class="chronicles-card campaign-entry-list scroll-mt-4"
        aria-labelledby="quetes"
        :style="{ borderImageSource: panelFrame }"
    >
        <h2 id="quetes" tabindex="-1" class="py-3 text-center">
            Quêtes de votre campagne
        </h2>
        <p
            v-if="!quests.length"
            class="chronicles-empty mt-4"
            :class="{ 'bg-transparent': panelFrame }"
        >
            Aucune quête enregistrée pour cette campagne.
        </p>
        <CampaignQuestStrip
            v-else
            class="mt-4"
            :campaign-id="campaignId"
            :quests="quests"
            :default-image="defaultImage"
            vertical
        />
    </section>
</template>

<style scoped>
.quest-creation-card {
    container: campaign-editor / inline-size;
}

.quest-draft-card {
    grid-column: 1 / -1;
    order: 1;
}

.quest-creation-form > * {
    min-width: 0;
}

@container campaign-editor (min-width: 42rem) {
    .quest-creation-form {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: start;
    }

    .quest-creation-form > .quest-form-wide {
        grid-column: 1 / -1;
    }
}
</style>
