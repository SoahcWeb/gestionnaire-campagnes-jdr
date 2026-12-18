<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { PlaceSession } from '@/lib/campaignPlaces';

const props = defineProps<{
    action: string;
    sessions: PlaceSession[];
    system?: string;
}>();
const emit = defineEmits<{
    saved: [kind: 'visit' | 'note', visibility: string];
}>();
const kind = defineModel<'visit' | 'note' | null>({ required: true });
const open = computed(() => kind.value !== null);
const visibility = ref('private');
watch(kind, () => {
    visibility.value = 'private';
});
const today = () => new Date().toLocaleDateString('sv-SE');
const formatSession = new Intl.DateTimeFormat('fr', { dateStyle: 'medium' });

function saved() {
    if (kind.value) emit('saved', kind.value, visibility.value);
    kind.value = null;
}
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            (value) => {
                if (!value) kind = null;
            }
        "
    >
        <DialogContent
            class="place-activity-dialog max-h-[90dvh] overflow-y-auto"
            :data-system="props.system"
        >
            <DialogTitle>{{
                kind === 'visit'
                    ? 'Enregistrer une visite'
                    : 'Ajouter une note rapide'
            }}</DialogTitle>
            <DialogDescription>
                {{
                    kind === 'visit'
                        ? 'La visite apparaîtra dans l’historique visible aux joueurs.'
                        : 'La date de création est enregistrée automatiquement.'
                }}
            </DialogDescription>
            <Form
                v-if="kind"
                :key="kind"
                :action="action"
                method="post"
                error-bag="place-activity"
                :options="{ preserveScroll: true }"
                class="grid gap-3"
                @success="saved"
                v-slot="{ errors, processing }"
            >
                <input type="hidden" name="action" :value="kind" />
                <InputError :message="errors.action" />
                <template v-if="kind === 'visit'">
                    <div class="grid gap-1">
                        <Label for="place-visit-date">Date de visite</Label>
                        <Input
                            id="place-visit-date"
                            name="visit_date"
                            type="date"
                            :default-value="today()"
                            required
                            :aria-invalid="!!errors.visit_date"
                        />
                        <InputError :message="errors.visit_date" />
                    </div>
                    <div class="grid gap-1">
                        <Label for="place-visit-group"
                            >Groupe (facultatif)</Label
                        >
                        <Input
                            id="place-visit-group"
                            name="group"
                            maxlength="120"
                            :aria-invalid="!!errors.group"
                        />
                        <InputError :message="errors.group" />
                    </div>
                    <div class="grid gap-1">
                        <Label for="place-visit-comment"
                            >Commentaire public (facultatif)</Label
                        >
                        <textarea
                            id="place-visit-comment"
                            name="comment"
                            rows="3"
                            maxlength="2000"
                            :aria-invalid="!!errors.comment"
                        />
                        <InputError :message="errors.comment" />
                    </div>
                </template>
                <template v-else>
                    <div class="grid gap-1">
                        <Label for="quick-place-note">Note</Label>
                        <textarea
                            id="quick-place-note"
                            name="note"
                            rows="4"
                            maxlength="2000"
                            required
                            :aria-invalid="!!errors.note"
                        />
                        <InputError :message="errors.note" />
                    </div>
                    <div class="grid gap-1">
                        <Label for="place-note-visibility">Visibilité</Label>
                        <select
                            id="place-note-visibility"
                            v-model="visibility"
                            name="visibility"
                            :aria-invalid="!!errors.visibility"
                        >
                            <option value="private">
                                Privée du maître du jeu
                            </option>
                            <option value="public">Visible aux joueurs</option>
                        </select>
                        <InputError :message="errors.visibility" />
                    </div>
                </template>
                <div v-if="sessions.length" class="grid gap-1">
                    <Label for="place-activity-session"
                        >Séance associée (facultatif)</Label
                    >
                    <select
                        id="place-activity-session"
                        name="session_id"
                        :aria-invalid="!!errors.session_id"
                    >
                        <option value="">Aucune séance</option>
                        <option
                            v-for="session in sessions"
                            :key="session.id"
                            :value="session.id"
                        >
                            Séance du
                            {{
                                formatSession.format(
                                    new Date(session.played_at),
                                )
                            }}
                        </option>
                    </select>
                    <InputError :message="errors.session_id" />
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="processing"
                        @click="kind = null"
                        >Annuler</Button
                    >
                    <Button
                        type="submit"
                        class="place-activity-submit"
                        :disabled="processing"
                        >Enregistrer</Button
                    >
                </div>
            </Form>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.place-activity-dialog {
    --place-dialog-accent: #385331;
    background: #faedce;
    border-color: #b08849;
    color: #382412;
}

.place-activity-dialog[data-system='cthulhu'] {
    --place-dialog-accent: #27524b;
}

.place-activity-dialog[data-system='vampire'] {
    --place-dialog-accent: #792b42;
}

.place-activity-dialog[data-system='starwars'] {
    --place-dialog-accent: var(--starwars-accent);
    background: var(--starwars-surface);
    border-color: var(--starwars-border);
    color: var(--starwars-ink);
}

.place-activity-dialog :is(textarea, select) {
    padding: 0.45rem 0.65rem;
    border: 1px solid var(--starwars-border, #a68a62);
    border-radius: 0.35rem;
    background: #fff8e9;
}

.place-activity-submit {
    border: 1px solid var(--starwars-border, #bc934d);
    background: var(--place-dialog-accent);
    color: #fff8e9;
}
</style>
