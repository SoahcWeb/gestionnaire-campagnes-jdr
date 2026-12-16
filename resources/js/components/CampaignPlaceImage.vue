<script setup lang="ts">
defineProps<{
    src: string;
    alt: string;
}>();
</script>

<template>
    <div class="place-image">
        <img :src="src" :alt="alt" />
    </div>
</template>

<style scoped>
.place-image {
    position: relative;
    width: 100%;
    max-width: 1024px;
    aspect-ratio: 1024 / 600;
    overflow: hidden;
}

.place-image img {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
}
</style>
