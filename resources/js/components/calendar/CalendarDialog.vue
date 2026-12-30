<script setup lang="ts">
import { X } from '@lucide/vue';
import { onMounted, useTemplateRef } from 'vue';

defineProps<{ title: string }>();
defineEmits<{ close: [] }>();
const dialog = useTemplateRef<HTMLDialogElement>('dialog');

onMounted(() => dialog.value?.showModal());
</script>

<template>
    <dialog
        ref="dialog"
        class="calendar-dialog calendar-panel"
        aria-labelledby="calendar-dialog-title"
        @cancel.prevent="$emit('close')"
        @click.self="$emit('close')"
    >
        <div class="calendar-dialog-inner">
            <header>
                <h2 id="calendar-dialog-title">{{ title }}</h2>
                <button
                    type="button"
                    class="calendar-button calendar-icon-button"
                    aria-label="Fermer"
                    @click="$emit('close')"
                >
                    <X aria-hidden="true" />
                </button>
            </header>
            <slot />
        </div>
    </dialog>
</template>
