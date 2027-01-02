<script setup lang="ts">
defineProps<{
    text?: boolean;
    image?: boolean;
    sheet?: boolean;
}>();
</script>

<template>
    <p
        v-if="text || image || sheet"
        class="flex flex-wrap gap-x-3 gap-y-1 text-sm font-medium"
    >
        <span v-if="text">Texte généré par IA</span>
        <span v-if="image">Illustration générée par IA</span>
        <span v-if="sheet">Fiche de jeu générée par IA</span>
    </p>
</template>
