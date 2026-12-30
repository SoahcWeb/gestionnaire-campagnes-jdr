<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import CampaignImageGenerator from '@/components/CampaignImageGenerator.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { assignImageFile } from '@/lib/campaignImages';
import type { QuestImageSettings } from '@/types/campaign';

const props = defineProps<{
    idPrefix: string;
    defaultImage: string;
    imageUrl?: string | null;
    settings?: QuestImageSettings | null;
    errors: Record<string, string>;
    campaignId: number;
    questId?: number;
    replacement?: boolean;
    withGeneratedText?: boolean;
}>();

const mode = ref(
    props.replacement ? 'upload' : (props.settings?.mode ?? 'default'),
);
const file = ref<File>();
const fileInput = ref<HTMLInputElement>();
const preview = ref<string>();

watch(file, (selected, _, onCleanup) => {
    const url = selected ? URL.createObjectURL(selected) : undefined;
    preview.value = url;
    if (url) onCleanup(() => URL.revokeObjectURL(url));
});

watch(mode, (value) => {
    if (value !== 'upload') file.value = undefined;
});

function chooseImage(event: Event) {
    file.value = (event.target as HTMLInputElement).files?.[0];
}

async function useGeneratedImage(selected: File) {
    mode.value = 'upload';
    await nextTick();
    assignImageFile(fileInput.value, selected);
    file.value = selected;
}

function cancelSelection() {
    if (fileInput.value) fileInput.value.value = '';
    file.value = undefined;
    mode.value = props.replacement
        ? 'upload'
        : (props.settings?.mode ?? 'default');
}
</script>

<template>
    <fieldset class="grid min-w-0 gap-2">
        <legend class="mb-2 font-semibold">Image de la quête</legend>
        <input
            v-if="replacement"
            type="hidden"
            name="image_settings[mode]"
            value="upload"
        />
        <Label v-else :for="`${idPrefix}-image-mode`">Source de l’image</Label>
        <select
            v-if="!replacement"
            :id="`${idPrefix}-image-mode`"
            v-model="mode"
            name="image_settings[mode]"
            class="chronicles-textarea"
            :aria-invalid="!!errors['image_settings.mode']"
        >
            <option value="default">Image par défaut</option>
            <option value="upload">Téléverser une image</option>
            <option value="generate">Générer une image</option>
        </select>
        <InputError :message="errors['image_settings.mode']" />

        <img
            v-if="mode === 'default'"
            :src="defaultImage"
            alt="Aperçu de l’illustration par défaut"
            class="max-h-40 max-w-full rounded object-contain"
        />
        <template v-else-if="mode === 'upload'">
            <Label :for="`${idPrefix}-image-file`">
                {{
                    imageUrl || preview ? 'Remplacer l’image' : 'Fichier image'
                }}
            </Label>
            <input
                :id="`${idPrefix}-image-file`"
                ref="fileInput"
                name="image_file"
                type="file"
                accept="image/png,image/jpeg,image/webp"
                :required="!imageUrl"
                :aria-invalid="!!errors.image_file"
                class="chronicles-textarea"
                @change="chooseImage"
            />
            <InputError :message="errors.image_file" />
            <img
                v-if="preview || imageUrl"
                :src="preview || imageUrl || undefined"
                alt="Aperçu de l’image de quête"
                class="max-h-64 max-w-full rounded object-contain"
            />
            <Button
                v-if="preview"
                type="button"
                variant="outline"
                class="justify-self-start"
                @click="cancelSelection"
            >
                Annuler la sélection
            </Button>
            <Button
                v-else-if="imageUrl && !replacement"
                type="button"
                variant="outline"
                class="justify-self-start"
                @click="mode = 'default'"
            >
                Retirer l’image
            </Button>
        </template>
        <template v-else>
            <p class="text-sm text-muted-foreground">
                La description et le style peuvent être conservés avec la quête.
            </p>
            <Label :for="`${idPrefix}-image-description`">
                Description souhaitée
            </Label>
            <textarea
                :id="`${idPrefix}-image-description`"
                name="image_settings[description]"
                :value="settings?.description ?? ''"
                :aria-invalid="!!errors['image_settings.description']"
                class="chronicles-textarea"
                maxlength="5000"
                rows="3"
                required
            />
            <InputError :message="errors['image_settings.description']" />
            <Label :for="`${idPrefix}-image-style`">Style souhaité</Label>
            <Input
                :id="`${idPrefix}-image-style`"
                name="image_settings[style]"
                :default-value="settings?.style ?? undefined"
                :aria-invalid="!!errors['image_settings.style']"
                maxlength="255"
            />
            <InputError :message="errors['image_settings.style']" />
        </template>
        <CampaignImageGenerator
            kind="quest"
            :campaign-id="campaignId"
            :item-id="questId"
            :with-generated-text="withGeneratedText"
            @use="useGeneratedImage"
        />
    </fieldset>
</template>
