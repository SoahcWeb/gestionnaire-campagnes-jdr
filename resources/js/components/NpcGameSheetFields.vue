<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type {
    GameSheetField,
    GameSheetSchema,
    NpcGameSheet,
} from '@/lib/npcGameSheet';

const props = defineProps<{ schema: GameSheetSchema; editable?: boolean }>();
const sheet = defineModel<NpcGameSheet>({ required: true });
const hasValue = (value: unknown) =>
    value !== undefined && value !== null && value !== '';
const integerFields = (field: GameSheetField) => field.min !== undefined;
const rows = computed(() =>
    Object.entries(props.schema.lists).filter(
        ([key]) => props.editable || sheet.value.lists[key]?.length,
    ),
);

function addRow(key: string) {
    (sheet.value.lists[key] ??= []).push({});
}
</script>

<template>
    <div class="grid min-w-0 gap-4">
        <p class="font-semibold">{{ schema.label }}</p>
        <p v-if="!editable && sheet.missingEssentials?.length" class="text-sm">
            À compléter :
            {{
                sheet.missingEssentials
                    .map((key) => schema.fields[key]?.label ?? key)
                    .join(', ')
            }}.
        </p>
        <div v-if="editable" class="npc-stat-grid">
            <label
                v-for="(field, key) in schema.fields"
                :key="key"
                class="grid gap-1"
            >
                {{ field.label }}
                <select
                    v-if="field.options"
                    v-model="sheet.values[key]"
                    class="chronicles-textarea"
                >
                    <option value="">Non renseigné</option>
                    <option
                        v-for="(label, value) in field.options"
                        :key="value"
                        :value="String(value)"
                    >
                        {{ label }}
                    </option>
                </select>
                <input
                    v-else
                    v-model="sheet.values[key]"
                    :type="integerFields(field) ? 'number' : 'text'"
                    :min="field.min"
                    :max="field.max"
                    :placeholder="field.dice ? '3D+1' : undefined"
                    class="chronicles-textarea"
                />
            </label>
        </div>
        <dl v-else class="npc-stat-grid">
            <template v-for="(field, key) in schema.fields" :key="key">
                <div v-if="hasValue(sheet.values[key])">
                    <dt class="font-semibold">{{ field.label }}</dt>
                    <dd>
                        {{
                            field.options?.[String(sheet.values[key])] ??
                            sheet.values[key]
                        }}
                    </dd>
                    <dd v-if="sheet.thresholds?.values?.[key]" class="text-sm">
                        Normal {{ sheet.thresholds.values[key].normal }} ·
                        Difficile {{ sheet.thresholds.values[key].hard }} ·
                        Extrême {{ sheet.thresholds.values[key].extreme }}
                    </dd>
                </div>
            </template>
            <div v-for="(value, label) in sheet.derived" :key="label">
                <dt class="font-semibold">{{ label }}</dt>
                <dd>{{ value }}</dd>
            </div>
        </dl>

        <section
            v-for="[key, list] in rows"
            :key="key"
            class="npc-stat-list grid gap-2"
        >
            <h4 class="font-semibold">{{ list.label }}</h4>
            <div
                v-for="(row, index) in sheet.lists[key]"
                :key="index"
                class="npc-stat-grid"
            >
                <template
                    v-for="(field, fieldKey) in list.fields"
                    :key="fieldKey"
                >
                    <label v-if="editable" class="grid gap-1">
                        {{ field.label }}
                        <select
                            v-if="field.options"
                            v-model="row[fieldKey]"
                            class="chronicles-textarea"
                        >
                            <option value="">Choisir</option>
                            <option
                                v-for="(label, value) in field.options"
                                :key="value"
                                :value="String(value)"
                            >
                                {{ label }}
                            </option>
                        </select>
                        <input
                            v-else
                            v-model="row[fieldKey]"
                            :type="integerFields(field) ? 'number' : 'text'"
                            :min="field.min"
                            :max="field.max"
                            :placeholder="field.dice ? '3D+1' : undefined"
                            class="chronicles-textarea"
                        />
                    </label>
                    <dl v-else-if="hasValue(row[fieldKey])">
                        <dt class="font-semibold">{{ field.label }}</dt>
                        <dd class="whitespace-pre-wrap">
                            {{
                                field.options?.[String(row[fieldKey])] ??
                                row[fieldKey]
                            }}
                        </dd>
                    </dl>
                </template>
                <p
                    v-if="
                        !editable &&
                        key === 'skills' &&
                        sheet.thresholds?.skills?.[index]
                    "
                    class="text-sm"
                >
                    Normal {{ sheet.thresholds.skills[index]?.normal }} ·
                    Difficile {{ sheet.thresholds.skills[index]?.hard }} ·
                    Extrême {{ sheet.thresholds.skills[index]?.extreme }}
                </p>
                <Button
                    v-if="editable"
                    type="button"
                    variant="ghost"
                    @click="sheet.lists[key].splice(index, 1)"
                >
                    Retirer la ligne
                </Button>
            </div>
            <Button
                v-if="editable"
                type="button"
                variant="outline"
                class="justify-self-start"
                :disabled="(sheet.lists[key]?.length ?? 0) >= 30"
                @click="addRow(key)"
            >
                Ajouter une ligne
            </Button>
        </section>

        <p v-if="editable" class="text-sm">
            Les valeurs dérivées sont calculées à l’enregistrement.
        </p>
    </div>
</template>

<style scoped>
.npc-stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 9rem), 1fr));
    gap: 0.65rem;
    min-width: 0;
    overflow-wrap: anywhere;
}

.npc-stat-list {
    border-block-start: 1px solid var(--campaign-border);
    padding-block-start: 0.65rem;
}

.npc-stat-list h4 {
    color: var(--campaign-accent);
}
</style>
