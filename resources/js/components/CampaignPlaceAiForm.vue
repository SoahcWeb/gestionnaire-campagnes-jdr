<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { placeTypes } from '@/lib/campaignPlaces';
import type {
    PlaceGenerationContext,
    PlaceRelations,
} from '@/lib/campaignPlaces';

defineProps<{
    context: PlaceGenerationContext;
    relations: PlaceRelations;
}>();

const fields = [
    { key: 'name', label: 'Nom du lieu (facultatif)' },
    { key: 'region', label: 'Région ou emplacement' },
    { key: 'ambience', label: 'Ambiance souhaitée' },
    { key: 'danger', label: 'Niveau de danger' },
];
</script>

<template>
    <section class="mt-4 grid gap-4" aria-labelledby="place-ai-title">
        <h3 id="place-ai-title">Générer un lieu avec l’IA</h3>
        <p id="place-ai-unavailable" class="chronicles-empty">
            La génération est indisponible. Aucun fournisseur IA n’est configuré
            pour les lieux.
        </p>
        <details class="rounded-md border p-3" open>
            <summary class="cursor-pointer font-semibold">
                Contexte de la campagne
            </summary>
            <div class="mt-2 grid gap-2 whitespace-pre-wrap">
                <p v-if="context.gameType">{{ context.gameType }}</p>
                <p v-if="context.description">{{ context.description }}</p>
                <p v-if="context.context">{{ context.context }}</p>
            </div>
        </details>
        <div class="place-ai-fields grid gap-4">
            <div v-for="field in fields" :key="field.key" class="grid gap-2">
                <Label :for="`place-ai-${field.key}`">{{ field.label }}</Label>
                <Input :id="`place-ai-${field.key}`" />
            </div>
            <div class="grid gap-2">
                <Label for="place-ai-type">Type de lieu</Label>
                <select id="place-ai-type" class="chronicles-textarea">
                    <option
                        v-for="(label, value) in placeTypes"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </div>
            <div class="col-span-full grid gap-2">
                <Label for="place-ai-idea">Idée du maître de jeu</Label>
                <textarea
                    id="place-ai-idea"
                    required
                    class="chronicles-textarea"
                    rows="3"
                />
            </div>
            <div class="grid gap-2">
                <Label for="place-ai-include">Éléments à inclure</Label>
                <textarea
                    id="place-ai-include"
                    class="chronicles-textarea"
                    rows="2"
                    :value="context.includeThemes ?? ''"
                />
            </div>
            <div class="grid gap-2">
                <Label for="place-ai-avoid">Éléments à éviter</Label>
                <textarea
                    id="place-ai-avoid"
                    class="chronicles-textarea"
                    rows="2"
                    :value="context.avoidThemes ?? ''"
                />
            </div>
            <template v-for="relation in relations" :key="relation.key">
                <fieldset
                    v-if="
                        relation.key !== 'neighbor_ids' &&
                        relation.options.length
                    "
                    class="grid gap-2"
                >
                    <legend class="mb-2 font-semibold">
                        {{ relation.label }}
                    </legend>
                    <label
                        v-for="option in relation.options"
                        :key="option.id"
                        class="flex items-start gap-2"
                    >
                        <input
                            type="checkbox"
                            class="mt-1"
                            :value="option.id"
                        />
                        {{ option.name }}
                    </label>
                </fieldset>
            </template>
            <div class="col-span-full grid gap-2">
                <Label for="place-ai-extra"
                    >Informations complémentaires (facultatif)</Label
                >
                <textarea
                    id="place-ai-extra"
                    class="chronicles-textarea"
                    rows="2"
                />
            </div>
        </div>
        <div class="flex justify-end">
            <Button
                type="button"
                disabled
                aria-describedby="place-ai-unavailable"
                >Générer le lieu</Button
            >
        </div>
    </section>
</template>

<style scoped>
@container place-editor (min-width: 34rem) {
    .place-ai-fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
