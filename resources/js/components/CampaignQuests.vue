<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Quest = {
    id: number;
    title: string;
    summary: string | null;
    status: 'proposed' | 'saved';
    save_url?: string;
};

const props = defineProps<{
    quests: Quest[];
    createUrl: string | null;
}>();

const history = computed(() =>
    props.quests.filter((quest) => quest.status === 'saved'),
);
const forms = computed(() => [
    ...(props.createUrl ? [{ action: props.createUrl, draft: null }] : []),
    ...props.quests.flatMap((quest) =>
        quest.save_url ? [{ action: quest.save_url, draft: quest }] : [],
    ),
]);
</script>

<template>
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
                <h3>{{ quest.title }}</h3>
                <p
                    v-if="quest.summary"
                    class="mt-1 whitespace-pre-wrap text-muted-foreground"
                >
                    {{ quest.summary }}
                </p>
            </li>
        </ul>
        <div v-if="forms.length" class="mt-5 grid gap-5">
            <p class="text-sm text-muted-foreground">
                La génération IA est actuellement indisponible.
            </p>
            <Form
                v-for="{ action, draft } in forms"
                :key="action"
                :action="action"
                :method="draft ? 'put' : 'post'"
                :error-bag="draft ? 'quest-' + draft.id : 'quest'"
                :options="{ preserveScroll: true }"
                reset-on-success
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
                        >Résumé</Label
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
                <div>
                    <Button type="submit" :disabled="processing"
                        >Enregistrer la quête</Button
                    >
                </div>
            </Form>
        </div>
    </section>
</template>
