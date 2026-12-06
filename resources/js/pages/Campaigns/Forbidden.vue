<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ShieldAlert } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
</script>

<template>
    <Head title="Accès refusé" />
    <main class="chronicles">
        <div class="chronicles-content">
            <header class="chronicles-banner">
                <div class="chronicles-banner-icon">
                    <ShieldAlert aria-hidden="true" />
                </div>
                <h1>Accès refusé</h1>
                <p>
                    Votre compte n’a pas l’autorisation d’accéder à cette
                    campagne ou d’effectuer cette action.
                </p>
                <Button as-child class="mt-5">
                    <Link :href="dashboard()">Retour à mes campagnes</Link>
                </Button>
            </header>
        </div>
    </main>
</template>
