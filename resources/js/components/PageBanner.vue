<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>();

const bannerImage = '/images/shared/banners/chroniques-page-banner.webp';
</script>

<template>
    <header class="page-banner">
        <div class="page-banner-art">
            <img
                :src="bannerImage"
                alt=""
                width="2172"
                height="724"
                class="page-banner-image"
            />
            <div
                class="page-banner-copy"
                :class="{ 'page-banner-copy--actions': $slots.actions }"
            >
                <div class="page-banner-text">
                    <h1>{{ title }}</h1>
                    <p v-if="subtitle" class="page-banner-subtitle">
                        {{ subtitle }}
                    </p>
                </div>
                <slot name="actions" />
            </div>
        </div>
    </header>
</template>

<style scoped>
.page-banner {
    container-type: inline-size;
    width: min(100%, 72rem);
    margin: 0 auto clamp(1.25rem, 3vw, 2rem);
    padding-block-start: var(--page-banner-start-padding, 15px);
    padding-block-end: var(--page-banner-end-padding, 0px);
    overflow: clip;
}

.page-banner-art {
    position: relative;
    /* The gold border starts about 98 pixels into the 2172-pixel-wide image. */
    margin-block-start: -4.5cqi;
    margin-block-end: var(--page-banner-end-trim, 0px);
}

.page-banner-image {
    display: block;
    width: 100%;
    height: auto;
}

.page-banner-copy {
    position: absolute;
    inset: 20% 7% 21% 13%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: clamp(0.1rem, 0.8cqi, 0.6rem);
    color: #301b0c;
    text-align: center;
}

.page-banner-text {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: clamp(0.1rem, 0.8cqi, 0.6rem);
}

.page-banner .page-banner-copy h1 {
    font-size: clamp(1rem, 5cqi, 3.5rem);
    line-height: 1.05;
    text-wrap: balance;
}

.page-banner-subtitle {
    font-size: clamp(0.69rem, 2.45cqi, 1.15rem);
    line-height: 1.1;
    text-wrap: balance;
}

@container (max-width: 420px) {
    .page-banner .page-banner-copy h1 {
        font-size: clamp(0.875rem, 4.7cqi, 1.25rem);
    }

    .page-banner-subtitle {
        font-size: clamp(0.625rem, 3cqi, 0.8rem);
    }
}

@container (max-width: 550px) {
    .page-banner-copy--actions {
        inset-block: 17%;
    }

    .page-banner .page-banner-copy--actions h1 {
        font-size: clamp(0.8rem, 4.2cqi, 1.4rem);
    }

    .page-banner-copy--actions .page-banner-subtitle {
        font-size: clamp(0.625rem, 2.5cqi, 0.85rem);
    }
}

@container (max-width: 480px) {
    .page-banner-art:has(.page-banner-copy--actions) {
        margin-block-end: 0;
    }

    .page-banner-copy--actions {
        display: contents;
    }

    .page-banner-copy--actions .page-banner-text {
        position: absolute;
        /* Keep the copy anchored to the image when actions add height below it. */
        inset: 6.67cqi 7% auto 13%;
        height: 19.67cqi;
    }
}
</style>
