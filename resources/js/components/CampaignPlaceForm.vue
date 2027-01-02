<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { TabsContent } from 'reka-ui';
import { computed, nextTick, ref, watch } from 'vue';
import CampaignPlaceImage from '@/components/CampaignPlaceImage.vue';
import CampaignImageGenerator from '@/components/CampaignImageGenerator.vue';
import CampaignPlaceTabs from '@/components/CampaignPlaceTabs.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { assignImageFile } from '@/lib/campaignImages';
import {
    placePrivateFields,
    placeInteractionFields,
    placePublicFields,
    placeStatuses,
    placeTypes,
} from '@/lib/campaignPlaces';
import type {
    CampaignPlace,
    PlaceEditTab,
    PlaceProposal,
    PlaceRelations,
} from '@/lib/campaignPlaces';

const props = defineProps<{
    action: string;
    campaignId?: number;
    place?: CampaignPlace;
    initialValues?: PlaceProposal;
    aiProof?: string;
    generating?: boolean;
    relations: PlaceRelations;
    defaultImage: string;
    initialTab?: PlaceEditTab;
}>();

const emit = defineEmits<{
    cancel: [];
    saved: [];
    saving: [active: boolean];
}>();
const values = computed(() => props.place ?? props.initialValues);
const tab = ref<string>(props.initialTab ?? 'general');
const editor = ref<HTMLElement>();

async function showError(errors: Record<string, string>) {
    const field = Object.keys(errors)[0];
    if (!field) return;

    if (/^(image_file|remove_image)$/.test(field)) tab.value = 'image';
    else if (
        /^details\.(character_ids|quest_ids|neighbor_ids|note_ids)/.test(field)
    )
        tab.value = 'links';
    else if (
        field === 'description' ||
        (field.startsWith('details.') && field !== 'details.region')
    )
        tab.value = 'description';
    else if (field.startsWith('private_details')) tab.value = 'secrets';
    else tab.value = 'general';

    await nextTick();
    const panel = editor.value?.querySelector<HTMLElement>(
        '[role="tabpanel"][data-state="active"]',
    );
    (
        panel?.querySelector<HTMLElement>('[aria-invalid="true"]') ?? panel
    )?.focus();
}

let pointKey = 0;
const points = ref(
    (values.value?.details?.points_of_interest ?? []).map((point) => ({
        ...point,
        key: pointKey++,
    })),
);
const fileInput = ref<HTMLInputElement | null>(null);
const file = ref<File>();
const preview = ref<string>();
const removeImage = ref(false);
const customImage = computed(
    () =>
        preview.value ||
        (!removeImage.value && props.place?.image_url) ||
        undefined,
);

watch(file, (selected, _, onCleanup) => {
    const url = selected ? URL.createObjectURL(selected) : undefined;
    preview.value = url;
    if (url) onCleanup(() => URL.revokeObjectURL(url));
});

function clearFile() {
    if (fileInput.value) fileInput.value.value = '';
    file.value = undefined;
}

function removePlaceImage() {
    clearFile();
    removeImage.value = Boolean(props.place?.image_url);
}

function chooseImage(event: Event) {
    file.value = (event.target as HTMLInputElement).files?.[0];
    if (file.value) removeImage.value = false;
}

function useGeneratedImage(selected: File) {
    assignImageFile(fileInput.value, selected);
    file.value = selected;
    removeImage.value = false;
}

function resetImageFields() {
    clearFile();
    removeImage.value = false;
}

watch(() => props.place?.image_url, resetImageFields);

function afterSave() {
    resetImageFields();
    if (!props.place) points.value = [];
    tab.value = 'general';
    emit('saved');
}
</script>

<template>
    <Form
        :action="action"
        method="post"
        :error-bag="place ? 'place-' + place.id : 'place'"
        :options="{ preserveScroll: true }"
        :reset-on-success="!place"
        novalidate
        class="mt-4"
        @start="emit('saving', true)"
        @finish="emit('saving', false)"
        @error="showError"
        @success="afterSave"
        v-slot="{ errors, processing }"
    >
        <input v-if="place" type="hidden" name="_method" value="PUT" />
        <input v-if="aiProof" name="ai_proof" type="hidden" :value="aiProof" />
        <div ref="editor">
            <CampaignPlaceTabs v-model="tab" show-secrets>
                <TabsContent
                    value="general"
                    force-mount
                    class="place-form mt-4 grid gap-4"
                >
                    <div class="grid gap-2">
                        <Label for="place-name">Nom du lieu</Label>
                        <Input
                            id="place-name"
                            name="name"
                            placeholder="Saisissez le nom du lieu"
                            :default-value="values?.name"
                            :aria-invalid="!!errors.name"
                            maxlength="120"
                            required
                        />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="place-type">Type de lieu</Label>
                        <select
                            id="place-type"
                            name="type"
                            class="chronicles-textarea"
                            :value="values?.type ?? 'other'"
                            :aria-invalid="!!errors.type"
                        >
                            <option
                                v-for="(label, value) in placeTypes"
                                :key="value"
                                :value="value"
                            >
                                {{ label }}
                            </option>
                        </select>
                        <InputError :message="errors.type" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="place-region">Région</Label>
                        <Input
                            id="place-region"
                            name="details[region]"
                            :default-value="values?.details?.region ?? ''"
                            maxlength="255"
                            :aria-invalid="!!errors['details.region']"
                        />
                        <InputError :message="errors['details.region']" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="place-status">Statut</Label>
                        <select
                            id="place-status"
                            name="status"
                            class="chronicles-textarea"
                            :value="values?.status ?? 'undiscovered'"
                            :aria-invalid="!!errors.status"
                        >
                            <option
                                v-for="(label, value) in placeStatuses"
                                :key="value"
                                :value="value"
                            >
                                {{ label }}
                            </option>
                        </select>
                        <InputError :message="errors.status" />
                    </div>
                    <div class="place-form-wide grid gap-2">
                        <Label for="place-summary">Description publique</Label>
                        <textarea
                            id="place-summary"
                            name="summary"
                            class="chronicles-textarea"
                            rows="3"
                            maxlength="5000"
                            placeholder="Décrivez brièvement ce lieu pour les joueurs…"
                            aria-describedby="place-summary-help"
                            :value="values?.summary ?? ''"
                            :aria-invalid="!!errors.summary"
                        />
                        <p id="place-summary-help" class="text-sm">
                            Visible aux joueurs
                        </p>
                        <InputError :message="errors.summary" />
                    </div>
                </TabsContent>
                <TabsContent
                    value="description"
                    force-mount
                    class="place-form mt-4 grid gap-4"
                >
                    <div
                        v-for="(label, field) in placeInteractionFields"
                        :key="field"
                        class="grid gap-2"
                    >
                        <Label :for="`place-${field}`">{{ label }}</Label>
                        <textarea
                            :id="`place-${field}`"
                            :name="`details[${field}]`"
                            class="chronicles-textarea"
                            rows="3"
                            maxlength="5000"
                            :value="values?.details?.[field] ?? ''"
                            :aria-invalid="!!errors[`details.${field}`]"
                        />
                        <InputError :message="errors[`details.${field}`]" />
                    </div>
                    <div class="place-form-wide grid gap-2">
                        <Label for="place-description"
                            >Description à lire aux joueurs</Label
                        >
                        <textarea
                            id="place-description"
                            name="description"
                            class="chronicles-textarea"
                            rows="4"
                            maxlength="10000"
                            :value="values?.description ?? ''"
                            :aria-invalid="!!errors.description"
                        />
                        <InputError :message="errors.description" />
                    </div>
                    <div
                        v-for="(label, field) in placePublicFields"
                        :key="field"
                        class="grid gap-2"
                    >
                        <Label :for="`place-${field}`">{{ label }}</Label>
                        <textarea
                            :id="`place-${field}`"
                            :name="`details[${field}]`"
                            class="chronicles-textarea"
                            rows="2"
                            maxlength="5000"
                            :value="values?.details?.[field] ?? ''"
                            :aria-invalid="!!errors[`details.${field}`]"
                        />
                        <InputError :message="errors[`details.${field}`]" />
                    </div>

                    <fieldset class="place-form-wide grid gap-3">
                        <legend class="mb-2 font-semibold">
                            Points d’intérêt
                        </legend>
                        <InputError
                            :message="errors['details.points_of_interest']"
                        />
                        <div
                            v-for="(point, index) in points"
                            :key="point.key"
                            class="grid gap-2 rounded-md border p-3"
                        >
                            <Label :for="`place-point-${point.key}-name`"
                                >Nom du point d’intérêt</Label
                            >
                            <Input
                                :id="`place-point-${point.key}-name`"
                                v-model="point.name"
                                :name="`details[points_of_interest][${index}][name]`"
                                maxlength="120"
                                required
                                :aria-invalid="
                                    !!errors[
                                        `details.points_of_interest.${index}.name`
                                    ]
                                "
                            />
                            <InputError
                                :message="
                                    errors[
                                        `details.points_of_interest.${index}.name`
                                    ]
                                "
                            />
                            <Label :for="`place-point-${point.key}-description`"
                                >Description</Label
                            >
                            <textarea
                                :id="`place-point-${point.key}-description`"
                                v-model="point.description"
                                :name="`details[points_of_interest][${index}][description]`"
                                class="chronicles-textarea"
                                rows="2"
                                maxlength="5000"
                                :aria-invalid="
                                    !!errors[
                                        `details.points_of_interest.${index}.description`
                                    ]
                                "
                            />
                            <InputError
                                :message="
                                    errors[
                                        `details.points_of_interest.${index}.description`
                                    ]
                                "
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="justify-self-start"
                                @click="points.splice(index, 1)"
                                >Retirer ce point</Button
                            >
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            class="justify-self-start"
                            :disabled="points.length >= 30"
                            @click="
                                points.push({
                                    key: pointKey++,
                                    name: '',
                                    description: '',
                                })
                            "
                            >Ajouter un point d’intérêt</Button
                        >
                    </fieldset>
                </TabsContent>
                <TabsContent
                    value="links"
                    force-mount
                    class="place-form mt-4 grid gap-4"
                >
                    <fieldset
                        v-for="relation in relations"
                        :key="relation.key"
                        class="grid content-start gap-2"
                    >
                        <legend class="mb-2 font-semibold">
                            {{ relation.label }}
                        </legend>
                        <p
                            v-if="!relation.options.length"
                            class="text-sm text-muted-foreground"
                        >
                            Aucun élément disponible.
                        </p>
                        <label
                            v-for="option in relation.options"
                            :key="option.id"
                            class="flex items-start gap-2"
                        >
                            <input
                                type="checkbox"
                                class="mt-1 shrink-0"
                                :name="`details[${relation.key}][]`"
                                :value="option.id"
                                :checked="
                                    values?.details?.[relation.key]?.some(
                                        (id) => Number(id) === option.id,
                                    )
                                "
                            />
                            {{ option.name }}
                        </label>
                        <template v-for="(message, path) in errors" :key="path">
                            <InputError
                                v-if="
                                    String(path) ===
                                        `details.${relation.key}` ||
                                    String(path).startsWith(
                                        `details.${relation.key}.`,
                                    )
                                "
                                :message="message"
                            />
                        </template>
                    </fieldset>
                </TabsContent>
                <TabsContent
                    value="image"
                    force-mount
                    class="place-form mt-4 grid gap-4"
                >
                    <fieldset class="place-form-wide grid content-start gap-2">
                        <legend class="mb-2 font-semibold">
                            Image du lieu
                        </legend>
                        <Label for="place-image">{{
                            place?.image_url
                                ? 'Remplacer l’image'
                                : 'Téléverser une image'
                        }}</Label>
                        <input
                            id="place-image"
                            ref="fileInput"
                            name="image_file"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            class="chronicles-textarea"
                            :aria-invalid="!!errors.image_file"
                            @change="chooseImage"
                        />
                        <input
                            type="hidden"
                            name="remove_image"
                            :value="removeImage ? '1' : '0'"
                        />
                        <InputError :message="errors.image_file" />
                        <CampaignImageGenerator
                            v-if="campaignId"
                            kind="place"
                            :campaign-id="campaignId"
                            :item-id="place?.id"
                            :disabled="processing"
                            @use="useGeneratedImage"
                        />
                        <p v-if="!customImage" class="text-sm">
                            Image par défaut
                        </p>
                        <CampaignPlaceImage
                            :src="customImage || defaultImage"
                            alt="Aperçu de l’image du lieu"
                            class="rounded"
                        />
                        <Button
                            v-if="preview"
                            type="button"
                            variant="outline"
                            class="justify-self-start"
                            @click="clearFile"
                            >Annuler la sélection</Button
                        >
                        <Button
                            v-else-if="place?.image_url && !removeImage"
                            type="button"
                            variant="outline"
                            class="justify-self-start"
                            @click="removePlaceImage"
                            >Retirer l’image</Button
                        >
                        <Button
                            v-else-if="removeImage"
                            type="button"
                            variant="outline"
                            class="justify-self-start"
                            @click="removeImage = false"
                            >Conserver l’image actuelle</Button
                        >
                    </fieldset>
                </TabsContent>
                <TabsContent
                    value="secrets"
                    force-mount
                    class="place-form mt-4 grid gap-4"
                >
                    <fieldset class="place-form-wide place-form grid gap-4">
                        <legend class="mb-2 font-semibold">
                            Réservé au maître de jeu
                        </legend>
                        <div
                            v-for="(label, field) in placePrivateFields"
                            :key="field"
                            class="grid gap-2"
                        >
                            <Label :for="`place-private-${field}`">{{
                                label
                            }}</Label>
                            <textarea
                                :id="`place-private-${field}`"
                                :name="`private_details[${field}]`"
                                class="chronicles-textarea"
                                rows="3"
                                maxlength="10000"
                                :value="values?.private_details?.[field] ?? ''"
                                :aria-invalid="
                                    !!errors[`private_details.${field}`]
                                "
                            />
                            <InputError
                                :message="errors[`private_details.${field}`]"
                            />
                        </div>
                    </fieldset>
                </TabsContent>
            </CampaignPlaceTabs>
        </div>
        <div class="mt-4 flex flex-wrap justify-end gap-2 border-t pt-3">
            <Button
                type="button"
                variant="outline"
                :disabled="processing || generating"
                @click="emit('cancel')"
                >Annuler</Button
            >
            <Button
                type="submit"
                class="place-primary"
                :disabled="processing || generating"
                >Enregistrer le lieu</Button
            >
        </div>
    </Form>
</template>

<style scoped>
.place-form {
    min-width: 0;
}

.place-form[data-state='inactive'] {
    display: none;
}

.place-form > * {
    min-width: 0;
}

@container place-editor (min-width: 36rem) {
    .place-form {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: start;
    }

    .place-form > .place-form-wide {
        grid-column: 1 / -1;
    }
}
</style>
