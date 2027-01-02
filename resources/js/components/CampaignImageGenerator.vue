<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Sparkles } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { useImagePreview } from '@/lib/campaignImages';
import type { PlaceGenerationPricing } from '@/lib/campaignPlaces';
import { proposedGenerationCredits, proposedImageOffer } from '@/lib/pricing';

const props = defineProps<{
    kind: 'campaign' | 'place' | 'quest';
    campaignId?: number;
    itemId?: number;
    controlled?: boolean;
    saved?: boolean;
    disabled?: boolean;
    withGeneratedText?: boolean;
}>();
const page = usePage<{
    placeGenerationPricing?: PlaceGenerationPricing | null;
    questGenerationPricing?: PlaceGenerationPricing | null;
}>();
const imageOffer = computed(() => {
    const pricing =
        props.kind === 'place'
            ? page.props.placeGenerationPricing
            : props.kind === 'quest'
              ? page.props.questGenerationPricing
              : null;
    return proposedImageOffer(
        pricing?.image?.quality,
        pricing?.image?.resolution,
    );
});
const emit = defineEmits<{ use: [file: File] }>();
const panel = ref<HTMLElement>();
const previewPanel = ref<HTMLElement>();
const expanded = ref(false);
const direction = ref('');
const { file, preview, error, busy, generate, cancel } = useImagePreview();
const url = computed(() =>
    props.campaignId
        ? `/campaigns/${props.campaignId}/images/${props.kind}/generate`
        : '/campaigns/images/generate',
);

const commonFields = {
    name: 'name',
    description: 'description',
    context: 'context',
    game_type: 'game_type',
    themes: 'settings[include_themes]',
    avoid_themes: 'settings[avoid_themes]',
    scene: 'settings[map_description]',
    style: 'settings[map_style]',
};
const placeFields = {
    name: 'name',
    type: 'type',
    description: 'summary',
    ambience: 'details[ambience]',
    region: 'details[region]',
};
const questFields = {
    name: 'title',
    description: 'summary',
    start_place_id: 'details[start_place_id]',
    scene: 'image_settings[description]',
    style: 'image_settings[style]',
};
const fieldLimits: Record<string, number> = {
    name: 255,
    description: 1500,
    context: 1000,
    game_type: 120,
    themes: 750,
    type: 80,
    ambience: 500,
    region: 255,
    avoid_themes: 750,
    scene: 750,
    style: 255,
};

async function open() {
    expanded.value = true;
    await nextTick();
    previewPanel.value?.focus();
}

function select(selected: File) {
    cancel();
    void open();
    if (
        !['image/png', 'image/jpeg', 'image/webp'].includes(selected.type) ||
        selected.size > 10 * 1024 * 1024
    ) {
        error.value =
            'Choisissez une image PNG, JPEG ou WebP de 10 Mio maximum.';
        return;
    }
    file.value = selected;
}

function close() {
    cancel();
    expanded.value = false;
}

function requestImage() {
    if (props.disabled) return;
    const form = panel.value?.closest('form');
    const data = form ? new FormData(form) : null;
    const fields =
        props.kind === 'place'
            ? placeFields
            : props.kind === 'quest'
              ? questFields
              : commonFields;
    const context: Record<string, unknown> = {
        item_id: props.itemId,
        direction: direction.value,
    };
    for (const [field, name] of Object.entries(fields)) {
        const value = data?.get(name);
        if (typeof value === 'string' && value.trim()) {
            context[field] =
                field === 'start_place_id'
                    ? Number(value)
                    : value.slice(0, fieldLimits[field]);
        }
    }
    const readAloud = props.kind === 'place' && data?.get('description');
    if (!context.description && typeof readAloud === 'string')
        context.description = readAloud.slice(0, 1500);
    void generate(
        url.value,
        context,
        'Lancer une génération OpenRouter ? Le coût dépend du modèle, de la qualité et de la résolution configurés.',
    );
}

function useImage() {
    if (!file.value || busy.value || props.disabled) return;
    emit('use', file.value);
    if (!props.saved) close();
}

defineExpose({ open, select, close });
</script>

<template>
    <div
        v-show="!controlled || expanded"
        ref="panel"
        class="grid min-w-0 gap-3"
    >
        <Button
            v-if="!controlled && !expanded"
            type="button"
            variant="outline"
            class="justify-self-start"
            :disabled="disabled"
            @click="open"
        >
            <Sparkles aria-hidden="true" /> Générer une image
        </Button>
        <section
            v-if="expanded"
            ref="previewPanel"
            aria-label="Prévisualisation d’illustration"
            :aria-busy="busy"
            tabindex="-1"
            class="grid min-w-0 gap-3 rounded-md border p-3"
        >
            <label class="grid gap-1">
                Indications artistiques (facultatif)
                <textarea
                    v-model="direction"
                    class="chronicles-textarea"
                    rows="2"
                    maxlength="500"
                />
            </label>
            <p v-if="imageOffer" class="text-sm">
                {{ imageOffer.label }} · Crédits par génération ou régénération
                : <strong>{{ imageOffer.credits }} crédits</strong> par appel
                réussi.
            </p>
            <p
                v-if="imageOffer && kind === 'quest' && withGeneratedText"
                class="text-sm"
            >
                Total pour la quête et cette illustration :
                <strong
                    >{{
                        proposedGenerationCredits.quest + imageOffer.credits
                    }}
                    crédits</strong
                >.
            </p>
            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ error }} Vous pouvez poursuivre sans illustration générée.
            </p>
            <p v-if="busy" role="status">Génération de l’image en cours…</p>
            <img
                v-if="preview"
                :src="preview"
                alt="Aperçu de l’illustration à valider"
                class="max-h-96 w-full rounded object-contain"
                :class="{ 'aspect-[128/75]': kind === 'place' }"
            />
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    :disabled="busy || disabled"
                    @click="requestImage"
                    >{{
                        error
                            ? 'Réessayer'
                            : preview
                              ? 'Régénérer'
                              : 'Lancer la génération'
                    }}</Button
                >
                <Button
                    v-if="preview"
                    type="button"
                    variant="outline"
                    :disabled="busy || disabled"
                    @click="useImage"
                    >{{
                        saved
                            ? 'Enregistrer cette image'
                            : 'Utiliser cette image'
                    }}</Button
                >
                <Button
                    type="button"
                    variant="outline"
                    :disabled="disabled"
                    @click="close"
                    >Annuler</Button
                >
            </div>
        </section>
    </div>
</template>
