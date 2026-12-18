<script setup lang="ts">
defineProps<{ image: string }>();
</script>

<template>
    <div class="workspace-background-clip" aria-hidden="true">
        <div
            class="workspace-background"
            :style="{ backgroundImage: `url('${image}')` }"
        />
    </div>
</template>
