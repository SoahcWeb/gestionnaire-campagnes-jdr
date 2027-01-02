<script setup lang="ts">
import AiProvenance from '@/components/AiProvenance.vue';
import { router, usePage } from '@inertiajs/vue3';
import { Minus, Plus, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import NpcGameSheetFields from '@/components/NpcGameSheetFields.vue';
import { Button } from '@/components/ui/button';
import { useCampaignGeneration } from '@/lib/campaignGeneration';
import { editableGameSheet, normalizeGameSheet } from '@/lib/npcGameSheet';
import type { GameSheetSchema, NpcGameSheet } from '@/lib/npcGameSheet';
import { proposedGenerationCredits } from '@/lib/pricing';

type Profile = Record<string, string | null>;
type Candidate = {
    name: string;
    description: string | null;
    profile: Profile;
    secrets?: string | null;
    game_sheet?: NpcGameSheet | null;
};
type EntryNpcs = {
    fields: Record<string, string>;
    linked: (Candidate & {
        id: number;
        ai_generated?: boolean;
        ai_sheet_generated?: boolean;
        hasGameSheet?: boolean;
        detachUrl?: string;
        gameSheetUrl?: string;
        generateSheetUrl?: string;
    })[];
    manage: {
        generateUrl: string;
        storeUrl: string;
        attachUrl: string;
        existing: { id: number; name: string }[];
        max: number;
        roles: Record<string, string>;
        detailLevels: Record<string, string>;
        ruleset?: string | null;
        schemas?: Record<string, GameSheetSchema>;
    } | null;
};

const page = usePage<{ entryNpcs?: EntryNpcs | null }>();
const data = computed(() => {
    const props = page.props.entryNpcs;
    return props
        ? {
              ...props,
              linked: props.linked.map((npc) => ({
                  ...npc,
                  game_sheet: normalizeGameSheet(npc.game_sheet),
              })),
          }
        : null;
});
const manage = computed(() => data.value?.manage);
const expanded = ref(false);
const manual = ref(false);
const count = ref<number | ''>(1);
const role = ref('supporting');
const freeRole = ref('');
const detail = ref('standard');
const power = ref('standard');
const batchEdition = ref('');
const editingId = ref<number>();
const editedSheet = ref<NpcGameSheet>();
const sheetEdition = ref('');
const sheetRequest = useCampaignGeneration<NpcGameSheet, { ruleset: string }>();
const sheetBusy = sheetRequest.busy;
const sheetError = sheetRequest.error;

watch(sheetRequest.revision, () => {
    const sheet = sheetRequest.proposal.value;
    if (sheet && editingId.value !== undefined) {
        editedSheet.value = editableGameSheet(sheet.ruleset, sheet);
    }
});
const instructions = ref('');
const existingId = ref<number | ''>('');
const saving = ref(false);
const mutationError = ref('');
const status = ref('');
const candidates = ref<(Candidate & { key: number; selected: boolean })[]>([]);
const selected = computed(() => candidates.value.filter((npc) => npc.selected));
const countValid = computed(
    () =>
        typeof count.value === 'number' &&
        Number.isInteger(count.value) &&
        count.value >= 1 &&
        count.value <= (manage.value?.max ?? 1),
);

const { proposal, aiProof, revision, busy, error, generate, clear } =
    useCampaignGeneration<
        { npcs: Candidate[] },
        {
            count: number;
            role: string;
            role_description?: string;
            instructions: string;
            detail: string;
            power: string;
            ruleset?: string;
        }
    >();

watch(revision, () => {
    candidates.value = (proposal.value?.npcs ?? []).map((npc, key) => ({
        ...npc,
        profile: { ...npc.profile },
        key,
        selected: true,
    }));
});

function changeCount(delta: number) {
    count.value = Math.min(
        manage.value?.max ?? 1,
        Math.max(1, (count.value || 1) + delta),
    );
}

function requestNpcs() {
    if (
        !manage.value ||
        !countValid.value ||
        saving.value ||
        typeof count.value !== 'number'
    )
        return;
    if (proposal.value && candidates.value.length === 0) clear();

    void generate(manage.value.generateUrl, {
        count: count.value,
        role: role.value,
        role_description: role.value === 'free' ? freeRole.value : undefined,
        instructions: instructions.value,
        detail: detail.value,
        power: power.value,
        ruleset: batchEdition.value || undefined,
    });
}

function close() {
    clear();
    candidates.value = [];
    mutationError.value = '';
    expanded.value = false;
    manual.value = false;
}

function addManually() {
    manual.value = true;
    expanded.value = true;
    candidates.value = [
        { key: 0, selected: true, name: '', description: null, profile: {} },
    ];
}

function mutate(
    method: 'post' | 'put' | 'delete',
    url: string,
    payload:
        | { npcs: Candidate[]; ai_proof?: string }
        | { character_id: number }
        | { game_sheet: NpcGameSheet; ai_proof?: string }
        | Record<string, never>,
    success: () => void,
) {
    if (saving.value || busy.value) return;
    saving.value = true;
    mutationError.value = '';
    status.value = '';
    router.visit(url, {
        method,
        data: payload,
        preserveScroll: true,
        preserveState: true,
        errorBag: 'entryNpcs',
        onSuccess: success,
        onError: (errors) => {
            mutationError.value = Object.values(errors).join(' ');
        },
        onFinish: () => {
            saving.value = false;
        },
    });
}

function saveSelected() {
    if (!manage.value || !selected.value.length) return;
    const npcs = selected.value.map(
        ({ name, description, profile, secrets, game_sheet }) => ({
            name,
            description,
            profile,
            secrets,
            game_sheet: game_sheet
                ? editableGameSheet(game_sheet.ruleset, game_sheet)
                : undefined,
        }),
    );
    mutate(
        'post',
        manage.value.storeUrl,
        { npcs, ai_proof: manual.value ? undefined : aiProof.value },
        () => {
            close();
            status.value = 'Les PNJ sélectionnés sont associés à cette fiche.';
        },
    );
}

function editSheet(npc: EntryNpcs['linked'][number]) {
    sheetRequest.clear();
    editingId.value = npc.id;
    sheetEdition.value = npc.game_sheet?.ruleset ?? manage.value?.ruleset ?? '';
    editedSheet.value = sheetEdition.value
        ? editableGameSheet(sheetEdition.value, npc.game_sheet)
        : undefined;
}

function chooseSheetEdition() {
    sheetRequest.clear();
    editedSheet.value = sheetEdition.value
        ? editableGameSheet(sheetEdition.value)
        : undefined;
}

function cancelSheet() {
    sheetRequest.clear();
    editingId.value = undefined;
    editedSheet.value = undefined;
}

function saveSheet(url: string) {
    if (!editedSheet.value || sheetBusy.value) return;

    mutate(
        'put',
        url,
        { game_sheet: editedSheet.value, ai_proof: sheetRequest.aiProof.value },
        () => {
            cancelSheet();
            status.value = 'La fiche de jeu du PNJ a été mise à jour.';
        },
    );
}

function primaryStats(sheet: NpcGameSheet) {
    const schema = manage.value?.schemas?.[sheet.ruleset];
    if (!schema) return [];
    const entries = [
        ...[
            'ac',
            'hp',
            'hp_max',
            'sanity',
            'magic',
            'health',
            'willpower',
            'humanity',
            'hunger',
            'blood_pool',
            'wounds',
            'strain',
            'reflex',
            'wound_status',
            'dexterity',
            'knowledge',
        ]
            .filter((key) => sheet.values[key] !== undefined)
            .map((key) => [schema.fields[key].label, sheet.values[key]]),
        ...Object.entries(sheet.derived ?? {}).filter(([key]) =>
            [
                'Initiative',
                'PV maximum',
                'Encaissement',
                'Santé maximale',
                'Santé mentale initiale',
                'Points de magie maximum',
                'Volonté maximale',
            ].includes(key),
        ),
        ...[
            'brawn',
            'agility',
            'intellect',
            'cunning',
            'willpower',
            'presence',
            'str',
            'dex',
            'con',
            'int',
            'strength',
            'stamina',
            'charisma',
        ]
            .filter((key) => schema.fields[key] && sheet.values[key] != null)
            .map((key) => [schema.fields[key].label, sheet.values[key]]),
    ];
    return entries.slice(0, 5).map(([label, value]) => `${label} ${value}`);
}

function hasStats(sheet?: NpcGameSheet | null): boolean {
    return (
        !!sheet &&
        (Object.keys(sheet.values).length > 0 ||
            Object.values(sheet.lists).some((rows) => rows.length > 0))
    );
}

function attach() {
    if (!manage.value || !existingId.value) return;
    mutate(
        'post',
        manage.value.attachUrl,
        { character_id: existingId.value },
        () => {
            existingId.value = '';
            status.value = 'Le PNJ existant est associé à cette fiche.';
        },
    );
}

function detach(url: string) {
    mutate('delete', url, {}, () => {
        status.value = 'Le PNJ a été retiré de cette fiche.';
    });
}
</script>

<template>
    <div v-if="data" class="grid min-w-0 gap-3">
        <p v-if="status" role="status">{{ status }}</p>
        <p v-if="mutationError" role="alert" class="text-destructive">
            {{ mutationError }}
        </p>

        <p v-if="!data.linked.length">Aucun PNJ associé à cette fiche.</p>
        <details
            v-for="npc in data.linked"
            :id="'pnj-' + npc.id"
            :key="npc.id"
            tabindex="-1"
            class="npc-panel"
        >
            <summary>
                <strong>{{ npc.name }}</strong>
                <span v-if="npc.profile?.role"> · {{ npc.profile.role }}</span>
                <span v-if="npc.profile?.profession">
                    · {{ npc.profile.profession }}</span
                >
                <span v-if="npc.game_sheet" class="npc-stat-summary">
                    <span
                        v-for="stat in primaryStats(npc.game_sheet)"
                        :key="stat"
                        >{{ stat }}</span
                    >
                </span>
            </summary>
            <div class="mt-2 grid gap-2">
                <AiProvenance
                    :text="npc.ai_generated"
                    :sheet="npc.ai_sheet_generated"
                />
                <p v-if="npc.description" class="whitespace-pre-wrap">
                    {{ npc.description }}
                </p>
                <p
                    v-if="
                        !hasStats(npc.game_sheet) &&
                        (manage || npc.hasGameSheet === false)
                    "
                >
                    Aucune fiche de jeu enregistrée
                </p>
                <dl v-if="npc.profile" class="npc-fields">
                    <template
                        v-for="(label, field) in data.fields"
                        :key="field"
                    >
                        <div v-if="npc.profile[field]">
                            <dt class="font-semibold">{{ label }}</dt>
                            <dd class="whitespace-pre-wrap">
                                {{ npc.profile[field] }}
                            </dd>
                        </div>
                    </template>
                </dl>
                <div v-if="npc.secrets" class="npc-panel">
                    <strong>Secrets du maître de jeu</strong>
                    <p class="whitespace-pre-wrap">{{ npc.secrets }}</p>
                </div>
                <details
                    v-if="
                        npc.game_sheet &&
                        manage?.schemas?.[npc.game_sheet.ruleset] &&
                        editingId !== npc.id
                    "
                    class="npc-panel"
                >
                    <summary>Afficher la fiche de jeu complète</summary>
                    <NpcGameSheetFields
                        class="mt-2"
                        :model-value="npc.game_sheet"
                        :schema="manage.schemas[npc.game_sheet.ruleset]"
                    />
                </details>
                <form
                    v-if="
                        editingId === npc.id &&
                        npc.gameSheetUrl &&
                        manage?.schemas
                    "
                    class="npc-panel grid gap-2"
                    @submit.prevent="saveSheet(npc.gameSheetUrl)"
                >
                    <label
                        v-if="!npc.game_sheet && !manage.ruleset"
                        class="grid gap-1"
                    >
                        Édition de la fiche de jeu
                        <select
                            v-model="sheetEdition"
                            class="chronicles-textarea"
                            :disabled="sheetBusy || saving"
                            @change="chooseSheetEdition"
                        >
                            <option value="">Choisir une édition</option>
                            <option
                                v-for="(schema, edition) in manage.schemas"
                                :key="edition"
                                :value="edition"
                            >
                                {{ schema.label }}
                            </option>
                        </select>
                    </label>
                    <div
                        v-if="npc.generateSheetUrl && sheetEdition"
                        class="grid gap-1"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            class="h-auto justify-self-start whitespace-normal"
                            :disabled="sheetBusy || busy || saving"
                            @click="
                                sheetRequest.generate(npc.generateSheetUrl, {
                                    ruleset: sheetEdition,
                                })
                            "
                        >
                            {{
                                sheetBusy
                                    ? 'Calcul de la proposition…'
                                    : 'Générer les statistiques uniquement'
                            }}
                        </Button>
                        <p class="text-sm">
                            L’identité et le profil narratif sont conservés.
                            Relisez la proposition avant de l’enregistrer.
                        </p>
                        <p
                            v-if="sheetError"
                            role="alert"
                            class="text-destructive"
                        >
                            {{ sheetError }}
                        </p>
                    </div>
                    <p
                        v-if="editedSheet"
                        class="npc-stat-summary"
                        aria-label="Résumé des statistiques"
                    >
                        <span
                            v-for="stat in primaryStats(editedSheet)"
                            :key="stat"
                            >{{ stat }}</span
                        >
                    </p>
                    <fieldset
                        v-if="
                            editedSheet && manage.schemas[editedSheet.ruleset]
                        "
                        :disabled="sheetBusy || saving"
                    >
                        <NpcGameSheetFields
                            v-model="editedSheet"
                            :schema="manage.schemas[editedSheet.ruleset]"
                            editable
                        />
                    </fieldset>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="editedSheet"
                            type="submit"
                            :disabled="saving || busy || sheetBusy"
                            >Enregistrer la fiche de jeu</Button
                        >
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="saving"
                            @click="cancelSheet"
                            >Annuler</Button
                        >
                    </div>
                </form>
                <Button
                    v-else-if="
                        npc.gameSheetUrl &&
                        Object.keys(manage?.schemas ?? {}).length
                    "
                    type="button"
                    variant="outline"
                    class="justify-self-start whitespace-normal"
                    :disabled="saving || busy"
                    @click="editSheet(npc)"
                >
                    {{
                        hasStats(npc.game_sheet)
                            ? 'Modifier la fiche de jeu'
                            : 'Ajouter une fiche de jeu'
                    }}
                </Button>
                <Button
                    v-if="npc.detachUrl"
                    type="button"
                    variant="outline"
                    class="justify-self-start whitespace-normal"
                    :disabled="saving || busy"
                    @click="detach(npc.detachUrl)"
                >
                    Retirer de cette fiche
                </Button>
            </div>
        </details>

        <template v-if="manage">
            <form
                v-if="manage.existing.length"
                class="grid gap-2"
                @submit.prevent="attach"
            >
                <label class="grid gap-1">
                    Lier un PNJ existant
                    <select
                        v-model="existingId"
                        class="chronicles-textarea"
                        required
                    >
                        <option value="" disabled>Choisir un personnage</option>
                        <option
                            v-for="npc in manage.existing"
                            :key="npc.id"
                            :value="npc.id"
                        >
                            {{ npc.name }}
                        </option>
                    </select>
                </label>
                <Button
                    type="submit"
                    variant="outline"
                    class="justify-self-start"
                    :disabled="!existingId || saving || busy"
                >
                    Lier le PNJ
                </Button>
            </form>

            <p
                v-if="
                    manage.schemas &&
                    Object.keys(manage.schemas).length &&
                    !manage.ruleset
                "
                class="text-sm"
            >
                Sans édition de campagne, choisissez une édition avant de
                générer des statistiques.
            </p>
            <div v-if="!expanded" class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    class="place-primary h-auto whitespace-normal"
                    :disabled="saving"
                    @click="expanded = true"
                >
                    <Sparkles aria-hidden="true" /> Générer des PNJ avec l’IA
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="saving"
                    @click="addManually"
                >
                    Ajouter un PNJ manuellement
                </Button>
            </div>

            <div v-else class="npc-panel grid gap-3">
                <p v-if="manual">
                    Création manuelle ·
                    {{ proposedGenerationCredits.manual }} crédit.
                </p>
                <form v-else class="grid gap-3" @submit.prevent="requestNpcs">
                    <div class="npc-fields">
                        <div class="grid gap-1">
                            <label for="entry-npc-count">Nombre de PNJ</label>
                            <div class="flex items-center gap-1">
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="outline"
                                    aria-label="Diminuer le nombre de PNJ"
                                    :disabled="
                                        busy || saving || Number(count) <= 1
                                    "
                                    @click="changeCount(-1)"
                                >
                                    <Minus aria-hidden="true" />
                                </Button>
                                <input
                                    id="entry-npc-count"
                                    v-model.number="count"
                                    type="number"
                                    min="1"
                                    :max="manage.max"
                                    class="chronicles-textarea min-w-0 text-center"
                                    required
                                />
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="outline"
                                    aria-label="Augmenter le nombre de PNJ"
                                    :disabled="
                                        busy ||
                                        saving ||
                                        Number(count) >= manage.max
                                    "
                                    @click="changeCount(1)"
                                >
                                    <Plus aria-hidden="true" />
                                </Button>
                            </div>
                        </div>
                        <label class="grid gap-1">
                            Rôle des PNJ
                            <select v-model="role" class="chronicles-textarea">
                                <option
                                    v-for="(label, key) in manage.roles"
                                    :key="key"
                                    :value="key"
                                >
                                    {{ label }}
                                </option>
                            </select>
                        </label>
                        <label v-if="role === 'free'" class="grid gap-1">
                            Précisez le rôle
                            <input
                                v-model="freeRole"
                                class="chronicles-textarea"
                                maxlength="200"
                                required
                            />
                        </label>
                        <label
                            v-if="
                                !manage.ruleset &&
                                Object.keys(manage.schemas ?? {}).length
                            "
                            class="grid gap-1"
                        >
                            Édition de jeu
                            <select
                                v-model="batchEdition"
                                class="chronicles-textarea"
                            >
                                <option value="">
                                    Générer le profil narratif uniquement
                                </option>
                                <option
                                    v-for="(schema, edition) in manage.schemas"
                                    :key="edition"
                                    :value="edition"
                                >
                                    {{ schema.label }}
                                </option>
                            </select>
                        </label>
                        <label
                            v-if="manage.ruleset || batchEdition"
                            class="grid gap-1"
                        >
                            Puissance du PNJ
                            <select v-model="power" class="chronicles-textarea">
                                <option value="modest">Modeste</option>
                                <option value="standard">Standard</option>
                                <option value="formidable">Redoutable</option>
                            </select>
                        </label>
                        <label class="grid gap-1">
                            Niveau de détail
                            <select
                                v-model="detail"
                                class="chronicles-textarea"
                            >
                                <option
                                    v-for="(label, key) in manage.detailLevels"
                                    :key="key"
                                    :value="key"
                                >
                                    {{ label }}
                                </option>
                            </select>
                        </label>
                    </div>
                    <label class="grid gap-1">
                        Instructions supplémentaires (facultatif)
                        <textarea
                            v-model="instructions"
                            class="chronicles-textarea"
                            rows="2"
                            maxlength="3000"
                        />
                    </label>
                    <p v-if="countValid">
                        Crédits par génération :
                        <strong
                            >{{
                                Number(count) *
                                proposedGenerationCredits.character
                            }}
                            crédits</strong
                        >
                        par appel réussi. Texte uniquement.
                    </p>
                    <p v-if="error" role="alert" class="text-destructive">
                        {{ error }}
                    </p>
                    <Button
                        type="submit"
                        class="place-primary justify-self-start"
                        :disabled="busy || saving || !countValid"
                    >
                        {{
                            busy
                                ? 'Génération en cours…'
                                : 'Générer les propositions'
                        }}
                    </Button>
                </form>

                <div
                    v-for="npc in candidates"
                    :key="npc.key"
                    class="npc-panel grid gap-2"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <label class="flex items-center gap-2">
                            <input
                                v-model="npc.selected"
                                type="checkbox"
                                :disabled="busy || saving"
                            />
                            {{ npc.name || 'Nouveau PNJ' }}
                        </label>
                        <Button
                            type="button"
                            variant="ghost"
                            :disabled="busy || saving"
                            @click="
                                candidates = candidates.filter(
                                    ({ key }) => key !== npc.key,
                                )
                            "
                        >
                            Retirer la proposition
                        </Button>
                    </div>
                    <details :open="manual || undefined">
                        <summary>Consulter et modifier le PNJ</summary>
                        <fieldset
                            class="npc-fields mt-2"
                            :disabled="busy || saving"
                        >
                            <label class="grid gap-1">
                                Nom complet
                                <input
                                    v-model="npc.name"
                                    class="chronicles-textarea"
                                    maxlength="120"
                                />
                            </label>
                            <label class="grid gap-1">
                                Apparence physique
                                <textarea
                                    v-model="npc.description"
                                    class="chronicles-textarea"
                                    rows="2"
                                    maxlength="2000"
                                />
                            </label>
                            <label
                                v-for="(label, field) in data.fields"
                                :key="field"
                                class="grid gap-1"
                            >
                                {{ label }}
                                <textarea
                                    v-model="npc.profile[field]"
                                    class="chronicles-textarea"
                                    rows="2"
                                    maxlength="1200"
                                />
                            </label>
                            <label class="grid gap-1">
                                Secrets du maître de jeu
                                <textarea
                                    v-model="npc.secrets"
                                    class="chronicles-textarea"
                                    rows="3"
                                    maxlength="3000"
                                />
                            </label>
                        </fieldset>
                    </details>
                    <details
                        v-if="
                            npc.game_sheet &&
                            manage.schemas?.[npc.game_sheet.ruleset]
                        "
                        class="npc-panel"
                    >
                        <summary>Afficher la fiche de jeu complète</summary>
                        <p
                            class="npc-stat-summary"
                            aria-label="Résumé des statistiques"
                        >
                            <span
                                v-for="stat in primaryStats(npc.game_sheet)"
                                :key="stat"
                                >{{ stat }}</span
                            >
                        </p>
                        <fieldset
                            class="mt-2 min-w-0"
                            :disabled="busy || saving"
                        >
                            <NpcGameSheetFields
                                v-model="npc.game_sheet"
                                :schema="manage.schemas[npc.game_sheet.ruleset]"
                                editable
                            />
                        </fieldset>
                    </details>
                    <Button
                        v-else-if="manage.ruleset"
                        type="button"
                        variant="outline"
                        class="justify-self-start"
                        :disabled="busy || saving"
                        @click="
                            npc.game_sheet = editableGameSheet(manage.ruleset)
                        "
                    >
                        Ajouter une fiche de jeu
                    </Button>
                </div>

                <p v-if="candidates.length" class="text-sm">
                    Un nom déjà présent dans la campagne réutilise la fiche
                    existante.
                </p>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="candidates.length"
                        type="button"
                        class="place-primary h-auto whitespace-normal"
                        :disabled="
                            !selected.length ||
                            selected.some(({ name }) => !name.trim()) ||
                            saving ||
                            busy
                        "
                        @click="saveSelected"
                    >
                        Enregistrer les PNJ sélectionnés
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="saving"
                        @click="close"
                        >Annuler</Button
                    >
                </div>
            </div>
        </template>
    </div>
</template>

<style scoped>
.npc-panel {
    min-width: 0;
    padding: 0.65rem;
    border: 1px solid var(--campaign-border);
    border-radius: 0.45rem;
    background: var(--campaign-surface);
    overflow-wrap: anywhere;
}

.npc-panel summary {
    cursor: pointer;
    color: var(--campaign-accent);
}

.npc-stat-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem 0.6rem;
    padding-block-start: 0.25rem;
    font-size: 0.8rem;
    color: var(--campaign-accent);
}

.npc-fields {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
    align-items: start;
    gap: 0.65rem;
    min-width: 0;
}
</style>
