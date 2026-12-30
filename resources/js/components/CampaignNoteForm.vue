<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

defineProps<{
    action: string;
    sessionId?: number;
    note?: {
        id: number;
        public_text: string | null;
        private_text?: string | null;
    };
}>();
</script>

<template>
    <Form
        :action="action"
        :method="note ? 'put' : 'post'"
        :error-bag="
            note
                ? 'note-' + note.id
                : sessionId
                  ? 'note-session-' + sessionId
                  : 'note'
        "
        :reset-on-success="!note"
        :options="{ preserveScroll: true }"
        class="grid gap-3"
        v-slot="{ errors, processing }"
    >
        <input
            v-if="sessionId"
            type="hidden"
            name="game_session_id"
            :value="sessionId"
        />
        <InputError :message="errors.game_session_id" />
        <div class="grid gap-2">
            <Label :for="'note-public-' + (note?.id ?? 'new')"
                >Partie publique</Label
            >
            <textarea
                :id="'note-public-' + (note?.id ?? 'new')"
                name="public_text"
                class="chronicles-textarea"
                rows="3"
                maxlength="10000"
                :value="note?.public_text ?? ''"
                :aria-invalid="!!errors.public_text"
            />
            <InputError :message="errors.public_text" />
        </div>
        <div class="grid gap-2">
            <Label :for="'note-private-' + (note?.id ?? 'new')"
                >Partie privée du maître de jeu</Label
            >
            <textarea
                :id="'note-private-' + (note?.id ?? 'new')"
                name="private_text"
                class="chronicles-textarea"
                rows="3"
                maxlength="10000"
                :value="note?.private_text ?? ''"
                :aria-invalid="!!errors.private_text"
            />
            <InputError :message="errors.private_text" />
        </div>
        <div>
            <Button type="submit" :disabled="processing">
                {{ note ? 'Enregistrer la note' : 'Ajouter une note' }}
            </Button>
        </div>
    </Form>
</template>
