<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { House } from '@lucide/vue';
import { home } from '@/routes';

defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <div class="chronicles-public chronicles-auth">
        <aside class="chronicles-night chronicles-auth-intro">
            <img
                class="public-illustration"
                src="/images/shared/night-map-panel.png"
                alt=""
            />
            <Link :href="home()" class="chronicles-brand">
                <img src="/images/landing/logo-dragon.png" alt="" />
                <span>Chroniques</span>
            </Link>
            <div class="chronicles-welcome">
                <p>Bienvenue dans Chroniques</p>
                <div class="chronicles-ornament" aria-hidden="true">✧</div>
                <p>Retrouvez vos campagnes et poursuivez vos aventures.</p>
            </div>
        </aside>

        <main class="chronicles-paper chronicles-auth-paper">
            <img
                class="public-illustration"
                src="/images/landing/parchment-map-bg.png"
                alt=""
            />
            <nav aria-label="Fil d’Ariane" class="chronicles-breadcrumb">
                <Link :href="home()">
                    <House aria-hidden="true" />
                    Accueil
                </Link>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ title }}</span>
            </nav>
            <div class="chronicles-auth-content">
                <header class="chronicles-auth-heading">
                    <h1>{{ title }}</h1>
                    <div class="chronicles-ornament" aria-hidden="true">✧</div>
                    <p>{{ description }}</p>
                </header>
                <slot />
            </div>
        </main>
    </div>
</template>
