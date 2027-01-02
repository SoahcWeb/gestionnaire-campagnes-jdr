<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Sparkles } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import CampaignArtwork from '@/components/CampaignArtwork.vue';
import CampaignCreationGuide from '@/components/CampaignCreationGuide.vue';
import CampaignCreationMethods from '@/components/CampaignCreationMethods.vue';
import CampaignGenerationForm from '@/components/CampaignGenerationForm.vue';
import CampaignSettingsFields from '@/components/CampaignSettingsFields.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCampaignGeneration } from '@/lib/campaignGeneration';
import type { GenerationRequest } from '@/lib/campaignGeneration';
import { store } from '@/routes/campaigns';
import type {
    CampaignCreationOptions,
    CampaignSettings,
} from '@/types/campaign';

const props = defineProps<{
    gameTypes: string[];
    creationOptions: Record<string, CampaignCreationOptions>;
    generateUrl: string | null;
}>();

const steps = [
    {
        title: 'Choisir le mode de création',
        advice: 'Écrivez votre campagne vous-même ou partez d’une proposition générée avec l’IA.',
    },
    {
        title: 'Choisir le système de jeu',
        advice: 'Choisissez les règles de la partie et, si elle est proposée, l’édition des fiches de jeu des PNJ.',
    },
    {
        title: 'Décrire l’univers',
        advice: 'Choisissez un titre, situez l’action et précisez l’ambiance et les enjeux.',
    },
    {
        title: 'Personnaliser la campagne',
        advice: 'Choisissez un cadre et ajoutez des règles, des thèmes ou une carte selon vos besoins.',
    },
    {
        title: 'Vérifier et créer',
        advice: 'Relisez vos choix. Vous pouvez revenir à une étape avant d’enregistrer la campagne.',
    },
];

const frameLabels: Record<string, string> = {
    royal: 'Royal',
    forest: 'Forêt',
    mountain: 'Montagne',
    nautical: 'Nautique',
};
const step = ref(0);
const furthest = ref(0);
const mode = ref<'manual' | 'ai'>();
const gameType = ref('');
const editions = ref<Record<string, string>>({});
const frames = ref<Record<string, string>>({});
const name = ref('');
const context = ref('');
const description = ref('');
const heading = ref<HTMLElement>();
const formFields = ref<HTMLElement>();
const saving = ref(false);
const review = ref<string[][]>([]);
const system = computed(() => props.creationOptions[gameType.value]);
const edition = computed({
    get: () => editions.value[gameType.value] ?? '',
    set: (value: string) => (editions.value[gameType.value] = value),
});
const frame = computed({
    get: () => frames.value[gameType.value] ?? '',
    set: (value: string) => (frames.value[gameType.value] = value),
});
const { proposal, aiProof, revision, busy, error, generate } =
    useCampaignGeneration<
        {
            name: string;
            game_type: string;
            context?: string | null;
            description?: string | null;
            settings?: CampaignSettings;
        },
        GenerationRequest & { npc_ruleset?: string }
    >();
const locked = computed(() => saving.value || busy.value);

watch(proposal, (values) => {
    if (!values) return;
    name.value = values.name;
    context.value = values.context ?? '';
    description.value = values.description ?? '';
});

function requestGeneration(input: GenerationRequest) {
    if (
        step.value !== 2 ||
        mode.value !== 'ai' ||
        !gameType.value ||
        locked.value
    )
        return;
    if (
        !proposal.value &&
        (name.value || context.value || description.value) &&
        !window.confirm(
            'Remplacer le texte déjà renseigné par la proposition IA ?',
        )
    )
        return;

    void generate(props.generateUrl, {
        ...input,
        game_type: gameType.value,
        npc_ruleset: edition.value || undefined,
    });
}

function collectReview() {
    const form = formFields.value?.closest('form');
    if (!form) return;
    const data = new FormData(form);
    const text = (field: string) => String(data.get(field) ?? '').trim();
    const file = data.get('map_file');
    const mapMode = text('settings[map_mode]');

    review.value = [
        ['Mode de création', mode.value === 'ai' ? 'Avec l’IA' : 'Manuelle'],
        ['Système de jeu', gameType.value],
        [
            'Édition des fiches de PNJ',
            system.value?.editions[edition.value] ?? '',
        ],
        ['Nom', name.value.trim()],
        ['Contexte', context.value.trim()],
        ['Description', description.value.trim()],
        ['Cadre', frameLabels[frame.value] ?? 'Automatique'],
        ['Règles maison', text('settings[house_rules]')],
        ['Thèmes à inclure', text('settings[include_themes]')],
        ['Thèmes à éviter', text('settings[avoid_themes]')],
        ['Nombre de joueurs prévu', text('settings[expected_players]')],
        [
            gameType.value === 'Vampire : la Mascarade'
                ? 'Expérience de départ'
                : 'Niveau de départ',
            text('settings[starting_experience]'),
        ],
        [
            'Carte',
            mapMode === 'upload' && file instanceof File
                ? file.name
                : mapMode === 'generate'
                  ? 'Description de carte enregistrée'
                  : 'Aucune carte',
        ],
        ['Description de la carte', text('settings[map_description]')],
        ['Style de la carte', text('settings[map_style]')],
    ].filter(([, value]) => value);
}

async function showStep(
    target: number,
    invalid?: HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement,
) {
    if (target === 4) collectReview();
    step.value = target;
    await nextTick();
    if (invalid) {
        invalid.reportValidity();
    } else {
        heading.value?.focus();
    }
}

function validateThrough(target: number) {
    if (!mode.value) {
        void showStep(0);
        return false;
    }
    const nameInput =
        formFields.value?.querySelector<HTMLInputElement>('#campaign-name');
    nameInput?.setCustomValidity(
        name.value.trim() ? '' : 'Renseignez le nom de la campagne.',
    );

    for (let index = 1; index < target; index++) {
        const invalid = formFields.value?.querySelector<
            HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
        >(
            `[data-creation-step="${index}"] :is(input, select, textarea):invalid`,
        );
        if (invalid) {
            furthest.value = index;
            void showStep(index, invalid);
            return false;
        }
    }
    return true;
}

function navigate(target: number) {
    if (locked.value || target === step.value) return;
    if (target > step.value && !validateThrough(target)) return;
    furthest.value = Math.max(furthest.value, target);
    void showStep(target);
}

function showFirstStep() {
    step.value = 0;
}

defineExpose({ showFirstStep });

function chooseMode(value: 'manual' | 'ai') {
    mode.value = value;
    navigate(1);
}

function beforeSave() {
    return step.value === 4 && !locked.value && validateThrough(4);
}

function revealErrors(errors: Record<string, string>) {
    const fields = Object.keys(errors);
    const target =
        fields.includes('game_type') || fields.includes('settings.npc_ruleset')
            ? 1
            : fields.some((field) =>
                    ['name', 'context', 'description'].includes(field),
                )
              ? 2
              : 3;
    furthest.value = target;
    void showStep(target);
}
</script>

<template>
    <div class="campaign-create-layout">
        <CampaignCreationGuide
            :step="step"
            :steps="steps"
            :furthest="furthest"
            :locked="locked"
            @select="navigate"
        />
        <div class="campaign-wizard">
            <h3 ref="heading" tabindex="-1">
                {{ steps[step].title }}
            </h3>
            <div
                v-if="generateUrl"
                v-show="step === 2 && mode === 'ai'"
                class="campaign-wizard-generation"
            >
                <p>
                    {{ gameType
                    }}<template v-if="edition">
                        · {{ system?.editions[edition] }}</template
                    >
                </p>
                <CampaignGenerationForm
                    kind="campaign"
                    :busy="busy"
                    :disabled="saving"
                    :error="error"
                    :has-proposal="!!proposal"
                    @generate="requestGeneration"
                    @manual="mode = 'manual'"
                />
            </div>
            <Button
                v-if="step === 2 && mode === 'manual' && error"
                type="button"
                variant="outline"
                @click="mode = 'ai'"
            >
                Revenir à la demande IA
            </Button>

            <Form
                v-bind="store.form()"
                novalidate
                class="campaign-form"
                :options="{ preserveScroll: 'errors', preserveState: 'errors' }"
                @before="beforeSave"
                @start="saving = true"
                @finish="saving = false"
                @error="revealErrors"
                v-slot="{ errors, processing }"
            >
                <p
                    v-if="Object.keys(errors).length"
                    role="alert"
                    class="text-sm font-medium text-red-800"
                >
                    Vérifiez les champs signalés.
                </p>

                <div ref="formFields">
                    <input
                        v-if="proposal && aiProof"
                        type="hidden"
                        name="ai_proof"
                        :value="aiProof"
                    />
                    <CampaignCreationMethods
                        v-if="step === 0"
                        kind="campaign"
                        artwork="dnd5e"
                        :manual-only="!generateUrl"
                        :selected-mode="mode"
                        @select="chooseMode"
                    />

                    <div
                        v-show="step === 1"
                        data-creation-step="1"
                        class="campaign-wizard-fields"
                    >
                        <div class="grid gap-1">
                            <Label for="campaign-game-type"
                                >Système de jeu</Label
                            >
                            <select
                                id="campaign-game-type"
                                v-model="gameType"
                                name="game_type"
                                required
                                :aria-invalid="!!errors.game_type"
                                :aria-describedby="
                                    errors.game_type
                                        ? 'campaign-game-type-error'
                                        : undefined
                                "
                            >
                                <option disabled value="">
                                    Choisir un système
                                </option>
                                <option
                                    v-for="type in gameTypes"
                                    :key="type"
                                    :value="type"
                                >
                                    {{ type }}
                                </option>
                            </select>
                            <InputError
                                id="campaign-game-type-error"
                                :message="errors.game_type"
                            />
                        </div>

                        <div
                            v-if="system && Object.keys(system.editions).length"
                            class="grid gap-1"
                        >
                            <Label for="campaign-edition"
                                >Édition des fiches de jeu des PNJ</Label
                            >
                            <select
                                id="campaign-edition"
                                v-model="edition"
                                name="settings[npc_ruleset]"
                                :aria-invalid="!!errors['settings.npc_ruleset']"
                            >
                                <option value="">Par défaut</option>
                                <option
                                    v-for="(label, value) in system.editions"
                                    :key="value"
                                    :value="value"
                                >
                                    {{ label }}
                                </option>
                            </select>
                            <InputError
                                :message="errors['settings.npc_ruleset']"
                            />
                        </div>
                        <img
                            v-if="gameType === 'Star Wars'"
                            src="/images/campaigns/themes/campaign-card-starwars.webp"
                            alt="Aperçu du thème Star Wars"
                            width="2172"
                            height="724"
                            class="w-full rounded-md"
                        />
                    </div>

                    <div
                        v-show="
                            step === 2 &&
                            (mode === 'manual' || proposal || name)
                        "
                        data-creation-step="2"
                        class="campaign-wizard-fields"
                    >
                        <h4 v-if="mode === 'ai' && proposal">
                            Proposition modifiable
                        </h4>
                        <p
                            v-if="
                                mode === 'ai' &&
                                proposal &&
                                proposal.game_type !== gameType
                            "
                            class="text-sm"
                        >
                            Cette proposition a été générée pour
                            {{ proposal.game_type }}. Adaptez-la à
                            {{ gameType }} ou générez une nouvelle proposition.
                        </p>
                        <div class="grid gap-1">
                            <Label for="campaign-name"
                                >Nom de la campagne</Label
                            >
                            <Input
                                id="campaign-name"
                                v-model="name"
                                name="name"
                                maxlength="120"
                                required
                                :aria-invalid="!!errors.name"
                                :aria-describedby="
                                    errors.name
                                        ? 'campaign-name-error'
                                        : undefined
                                "
                            />
                            <InputError
                                id="campaign-name-error"
                                :message="errors.name"
                            />
                        </div>
                        <div class="grid gap-1">
                            <Label for="campaign-context"
                                >Informations utiles pour la création</Label
                            >
                            <textarea
                                id="campaign-context"
                                v-model="context"
                                name="context"
                                rows="3"
                                maxlength="10000"
                                placeholder="Décrivez le contexte, l’ambiance, les thèmes et les enjeux de la campagne."
                                :aria-invalid="!!errors.context"
                                :aria-describedby="
                                    errors.context
                                        ? 'campaign-context-error'
                                        : undefined
                                "
                            />
                            <InputError
                                id="campaign-context-error"
                                :message="errors.context"
                            />
                        </div>
                        <div class="grid gap-1">
                            <Label for="campaign-description"
                                >Description de la campagne</Label
                            >
                            <textarea
                                id="campaign-description"
                                v-model="description"
                                name="description"
                                rows="3"
                                maxlength="10000"
                                :aria-invalid="!!errors.description"
                                :aria-describedby="
                                    errors.description
                                        ? 'campaign-description-error'
                                        : undefined
                                "
                            />
                            <InputError
                                id="campaign-description-error"
                                :message="errors.description"
                            />
                        </div>
                    </div>

                    <div
                        v-show="step === 3"
                        data-creation-step="3"
                        class="campaign-wizard-fields"
                    >
                        <div v-if="system" class="grid gap-1">
                            <Label for="campaign-frame"
                                >Cadre de la campagne</Label
                            >
                            <select
                                id="campaign-frame"
                                v-model="frame"
                                name="frame"
                                :aria-invalid="!!errors.frame"
                            >
                                <option value="">Automatique</option>
                                <option
                                    v-for="(_, id) in system.frames"
                                    :key="id"
                                    :value="id"
                                >
                                    {{ frameLabels[id] ?? id }}
                                </option>
                            </select>
                            <InputError :message="errors.frame" />
                            <CampaignArtwork
                                v-if="frame"
                                class="campaign-frame-preview"
                                :campaign-id="1"
                                :image-url="system.imageUrl"
                                :frame-id="frame"
                                :frame-image="system.frames[frame]"
                                :theme="system.theme"
                            />
                        </div>
                        <p class="text-sm">
                            Les réglages et la carte sont facultatifs.
                        </p>
                        <CampaignSettingsFields
                            :key="revision"
                            id-prefix="create-campaign"
                            :game-type="gameType"
                            :settings="proposal?.settings"
                            :errors="errors"
                        />
                    </div>

                    <dl v-if="step === 4" class="campaign-wizard-review">
                        <div v-for="[label, value] in review" :key="label">
                            <dt>{{ label }}</dt>
                            <dd>{{ value }}</dd>
                        </div>
                    </dl>
                </div>

                <div v-if="step > 0" class="campaign-wizard-actions">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="locked"
                        @click="navigate(step - 1)"
                        >Précédent</Button
                    >
                    <Button
                        v-if="step < 4"
                        type="button"
                        class="campaign-wizard-primary"
                        :disabled="
                            locked ||
                            (step === 2 &&
                                mode === 'ai' &&
                                !proposal &&
                                !name.trim())
                        "
                        @click="navigate(step + 1)"
                        >Suivant</Button
                    >
                    <Button
                        v-else
                        type="submit"
                        class="campaign-wizard-primary"
                        :disabled="locked || processing"
                    >
                        <Sparkles aria-hidden="true" />
                        {{
                            processing
                                ? 'Création en cours…'
                                : 'Créer la campagne'
                        }}
                    </Button>
                </div>
            </Form>
        </div>
    </div>
</template>

<style scoped>
.campaign-create-layout {
    --campaign-accent: #80530e;
    --campaign-border: #b18447;
    --campaign-surface: #fff0d2;
    --wizard-gap: clamp(0.75rem, 2.4vw, 1.75rem);
    display: grid;
    align-items: start;
    gap: var(--wizard-gap);
}

.campaign-wizard {
    container: campaign-editor / inline-size;
    display: grid;
    gap: 1rem;
    min-width: 0;
    padding: clamp(0.75rem, 2.3vw, 1.5rem);
    border: solid transparent;
    border-width: clamp(1.25rem, 2.8vw, 2.25rem) clamp(0.75rem, 1.8vw, 1.5rem);
    border-image: url('/images/campaigns/themes/campaign-info-frame-dnd5e.png')
        92 125 stretch;
    background: #ffe4b6 padding-box;
    overflow-wrap: anywhere;
}

.campaign-wizard h3 {
    font-size: clamp(1.2rem, 2.3vw, 1.75rem);
}

.campaign-wizard-generation {
    padding: 0.75rem;
    border: 1px solid var(--campaign-border);
    border-radius: 0.5rem;
    background: var(--campaign-surface);
}

.campaign-form,
.campaign-wizard-fields,
.campaign-wizard-review {
    display: grid;
    gap: 0.9rem;
    min-width: 0;
}

.campaign-form :deep(fieldset) {
    min-width: 0;
}

.campaign-form :deep(:is(input, select, textarea)) {
    width: 100%;
    min-width: 0;
    border: 1px solid #977042;
    border-radius: 0.4rem;
    background: #fff5df;
    padding: 0.4rem 0.6rem;
    color: var(--foreground);
    font-size: 1rem;
}

.campaign-form :deep(textarea) {
    resize: vertical;
}

.campaign-frame-preview {
    width: min(100%, 16rem);
}

.campaign-wizard-review dt {
    font-weight: 700;
}

.campaign-wizard-review dd {
    white-space: pre-wrap;
}

.campaign-wizard-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.6rem;
    justify-content: space-between;
    padding-top: 0.8rem;
    border-top: 1px solid var(--campaign-border);
}

.campaign-wizard-primary {
    height: auto;
    min-height: 2.5rem;
    max-width: 100%;
    white-space: normal;
}

.campaign-wizard-primary,
.campaign-wizard :deep(.place-method button) {
    border: 1px solid #8a5318;
    background: linear-gradient(#f5cc78, #c28631);
    color: #2d1708;
}

@container (min-width: 42rem) {
    .campaign-create-layout {
        grid-template-columns: minmax(0, 0.85fr) 1px minmax(0, 1.35fr);
    }

    .campaign-create-layout::before {
        grid-area: 1 / 2;
        align-self: stretch;
        background: #a7773c;
        content: '';
    }

    .campaign-wizard {
        grid-column: 3;
    }
}
</style>
