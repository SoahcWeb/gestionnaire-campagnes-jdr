<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import CampaignImageGenerator from '@/components/CampaignImageGenerator.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { assignImageFile } from '@/lib/campaignImages';
import type { CampaignSettings } from '@/types/campaign';

const props = defineProps<{
    idPrefix: string;
    gameType?: string | null;
    settings?: CampaignSettings | null;
    mapUrl?: string | null;
    campaignId?: number;
    errors: Record<string, string>;
}>();

const page = usePage<{
    npcRulesetOptions?: Record<string, string>;
    npcDefaultRuleset?: string | null;
}>();

const mapMode = ref(props.settings?.map_mode ?? 'none');
const mapFile = ref<File>();
const fileInput = ref<HTMLInputElement>();
const preview = ref<string>();

watch(mapFile, (file, _, onCleanup) => {
    const url = file ? URL.createObjectURL(file) : undefined;
    preview.value = url;
    if (url) onCleanup(() => URL.revokeObjectURL(url));
});

watch(mapMode, (mode) => {
    if (mode !== 'upload') mapFile.value = undefined;
});

const experienceLabel = computed(() => {
    if (props.gameType === 'Dungeons & Dragons 5e' || props.gameType === 'AD&D')
        return 'Niveau de départ';

    return props.gameType === 'Vampire : la Mascarade'
        ? 'Expérience de départ'
        : undefined;
});

const textFields = [
    { key: 'house_rules', label: 'Règles maison', max: 10000 },
    { key: 'include_themes', label: 'Thèmes à inclure', max: 5000 },
    { key: 'avoid_themes', label: 'Thèmes à éviter', max: 5000 },
] as const;

function chooseMap(event: Event) {
    mapFile.value = (event.target as HTMLInputElement).files?.[0];
}

async function useGeneratedMap(file: File) {
    mapMode.value = 'upload';
    await nextTick();
    assignImageFile(fileInput.value, file);
    mapFile.value = file;
}

function cancelMapSelection() {
    if (fileInput.value) fileInput.value.value = '';
    mapFile.value = undefined;
    mapMode.value = props.settings?.map_mode ?? 'none';
}
</script>

<template>
    <div class="grid gap-3">
        <div
            v-if="
                campaignId &&
                Object.keys(page.props.npcRulesetOptions ?? {}).length
            "
            class="grid gap-1"
        >
            <Label :for="`${idPrefix}-npc-ruleset`"
                >Édition des fiches de jeu des PNJ</Label
            >
            <select
                :id="`${idPrefix}-npc-ruleset`"
                name="settings[npc_ruleset]"
                class="chronicles-textarea"
                :value="
                    settings?.npc_ruleset ?? page.props.npcDefaultRuleset ?? ''
                "
                :aria-invalid="!!errors['settings.npc_ruleset']"
            >
                <option value="">Non renseignée</option>
                <option
                    v-for="(label, key) in page.props.npcRulesetOptions"
                    :key="key"
                    :value="key"
                >
                    {{ label }}
                </option>
            </select>
            <InputError :message="errors['settings.npc_ruleset']" />
        </div>
        <div v-for="field in textFields" :key="field.key" class="grid gap-1">
            <Label :for="`${idPrefix}-${field.key}`">
                {{ field.label }} (facultatif)
            </Label>
            <textarea
                :id="`${idPrefix}-${field.key}`"
                :name="`settings[${field.key}]`"
                :value="settings?.[field.key] ?? ''"
                :maxlength="field.max"
                :aria-invalid="!!errors[`settings.${field.key}`]"
                class="chronicles-textarea"
                rows="2"
            />
            <InputError :message="errors[`settings.${field.key}`]" />
        </div>
        <div class="grid gap-1">
            <Label :for="`${idPrefix}-expected-players`">
                Nombre de joueurs prévu (facultatif)
            </Label>
            <Input
                :id="`${idPrefix}-expected-players`"
                name="settings[expected_players]"
                type="number"
                min="1"
                max="100"
                :default-value="settings?.expected_players ?? undefined"
                :aria-invalid="!!errors['settings.expected_players']"
            />
            <InputError :message="errors['settings.expected_players']" />
        </div>
        <div v-if="experienceLabel" class="grid gap-1">
            <Label :for="`${idPrefix}-experience`">
                {{ experienceLabel }} (facultatif)
            </Label>
            <Input
                :id="`${idPrefix}-experience`"
                name="settings[starting_experience]"
                maxlength="255"
                :default-value="settings?.starting_experience ?? undefined"
                :aria-invalid="!!errors['settings.starting_experience']"
            />
            <InputError :message="errors['settings.starting_experience']" />
        </div>
        <fieldset class="grid gap-2">
            <legend class="mb-2 font-semibold">Carte de campagne</legend>
            <Label :for="`${idPrefix}-map-mode`">Source de la carte</Label>
            <select
                :id="`${idPrefix}-map-mode`"
                v-model="mapMode"
                name="settings[map_mode]"
                class="chronicles-textarea"
                :aria-invalid="!!errors['settings.map_mode']"
            >
                <option value="none">Aucune carte</option>
                <option value="upload">Téléverser une carte</option>
                <option value="generate">Générer une carte</option>
            </select>
            <InputError :message="errors['settings.map_mode']" />
            <template v-if="mapMode === 'upload'">
                <Label :for="`${idPrefix}-map-file`">
                    {{
                        mapUrl || preview
                            ? 'Remplacer la carte'
                            : 'Fichier de carte'
                    }}
                </Label>
                <input
                    :id="`${idPrefix}-map-file`"
                    ref="fileInput"
                    name="map_file"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    :required="!mapUrl"
                    :aria-invalid="!!errors.map_file"
                    class="chronicles-textarea"
                    @change="chooseMap"
                />
                <InputError :message="errors.map_file" />
                <img
                    v-if="preview || mapUrl"
                    :src="preview || mapUrl || undefined"
                    alt="Aperçu de la carte de campagne"
                    class="max-h-64 max-w-full object-contain"
                />
                <Button
                    v-if="preview"
                    type="button"
                    variant="outline"
                    class="justify-self-start"
                    @click="cancelMapSelection"
                >
                    Annuler la sélection
                </Button>
                <Button
                    v-else-if="mapUrl"
                    type="button"
                    variant="outline"
                    class="justify-self-start"
                    @click="mapMode = 'none'"
                >
                    Supprimer la carte
                </Button>
            </template>
            <template v-else-if="mapMode === 'generate'">
                <p class="text-sm">
                    La description et le style peuvent être enregistrés avec la
                    campagne.
                </p>
                <Label :for="`${idPrefix}-map-description`"
                    >Description souhaitée</Label
                >
                <textarea
                    :id="`${idPrefix}-map-description`"
                    name="settings[map_description]"
                    :value="settings?.map_description ?? ''"
                    maxlength="5000"
                    class="chronicles-textarea"
                    rows="3"
                    :aria-invalid="!!errors['settings.map_description']"
                />
                <InputError :message="errors['settings.map_description']" />
                <Label :for="`${idPrefix}-map-style`"
                    >Style ou format souhaité</Label
                >
                <Input
                    :id="`${idPrefix}-map-style`"
                    name="settings[map_style]"
                    maxlength="255"
                    :default-value="settings?.map_style ?? undefined"
                    :aria-invalid="!!errors['settings.map_style']"
                />
                <InputError :message="errors['settings.map_style']" />
            </template>
            <CampaignImageGenerator
                kind="campaign"
                :campaign-id="campaignId"
                @use="useGeneratedMap"
            />
        </fieldset>
    </div>
</template>
