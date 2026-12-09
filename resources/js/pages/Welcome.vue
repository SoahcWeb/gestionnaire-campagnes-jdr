<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { dashboard, login, register } from '@/routes';

const menuOpen = ref(false);
const menuToggle = ref<HTMLButtonElement | null>(null);

const navigation = [
    { href: '#fonctionnalites', label: 'Fonctionnalités' },
    { href: '#comment-ca-marche', label: 'Comment ça marche' },
    { href: '#tarifs', label: 'Tarifs' },
];

const features = [
    {
        title: 'Campagnes organisées',
        description:
            'Centralisez vos personnages, quêtes et notes de séance dans un seul espace.',
        icon: 'M12 2 2 7l10 5 10-5-10-5ZM2 12l10 5 10-5M2 17l10 5 10-5',
    },
    {
        title: 'Quêtes avec l’IA',
        description:
            'Une aide à la préparation de quêtes est prévue pour proposer des idées adaptées à votre univers.',
        icon: 'M12 3c1 6 3 8 9 9-6 1-8 3-9 9-1-6-3-8-9-9 6-1 8-3 9-9Z',
    },
    {
        title: 'Historique des séances',
        description:
            'Gardez la trace de vos parties et de l’évolution de votre histoire dans vos notes de séance.',
        icon: 'M3 5h18v16H3zM3 9h18M7 3v4M17 3v4',
    },
];

const steps = [
    {
        title: 'Votre contexte',
        description:
            'Décrivez votre univers, vos intrigues ou vos envies pour la suite.',
        icon: 'M6 17V5a2 2 0 0 1 2-2h10a3 3 0 0 1 3 3v2h-4m0-2v12a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3v-1h12v1a3 3 0 0 0 3 3M9 8h5m-5 4h5',
    },
    {
        title: 'Une proposition de quête',
        description:
            'L’IA vous suggère une idée de quête adaptée à votre campagne.',
        icon: 'M9 5c1 5 2 6 7 7-5 1-6 2-7 7-1-5-2-6-7-7 5-1 6-2 7-7Zm9-3c.5 2.5 1.5 3.5 4 4-2.5.5-3.5 1.5-4 4-.5-2.5-1.5-3.5-4-4 2.5-.5 3.5-1.5 4-4Z',
    },
    {
        title: 'Vous modifiez et enregistrez',
        description:
            'Personnalisez la proposition avant de l’ajouter à votre campagne.',
        icon: 'm14 5 5 5M3 21l5-1L21 7a2 2 0 0 0 0-3l-1-1a2 2 0 0 0-3 0L4 16l-1 5Z',
    },
];

function closeMenuOnEscape() {
    if (menuOpen.value) {
        menuOpen.value = false;
        menuToggle.value?.focus();
    }
}
</script>

<template>
    <Head title="Chroniques — Gestionnaire de campagnes JDR" />

    <div id="accueil" class="landing">
        <header class="landing-night">
            <div class="landing-shell landing-header">
                <a
                    class="landing-brand"
                    href="#accueil"
                    @click="menuOpen = false"
                >
                    <img src="/images/landing/logo-dragon.png" alt="" />
                    <span>Chroniques</span>
                </a>
                <button
                    ref="menuToggle"
                    class="landing-menu-toggle landing-button"
                    type="button"
                    aria-controls="landing-navigation"
                    :aria-expanded="menuOpen"
                    @click="menuOpen = !menuOpen"
                    @keydown.esc="closeMenuOnEscape"
                >
                    Menu
                </button>
                <nav
                    id="landing-navigation"
                    class="landing-nav"
                    :class="{ 'landing-nav-open': menuOpen }"
                    aria-label="Navigation principale"
                    @keydown.esc="closeMenuOnEscape"
                >
                    <div class="landing-nav-sections">
                        <a
                            v-for="item in navigation"
                            :key="item.href"
                            :href="item.href"
                            @click="menuOpen = false"
                        >
                            {{ item.label }}
                        </a>
                    </div>
                    <div class="landing-nav-account">
                        <Link
                            v-if="!$page.props.auth.user"
                            :href="login()"
                            @click="menuOpen = false"
                        >
                            Se connecter
                        </Link>
                        <Link
                            :href="
                                $page.props.auth.user ? dashboard() : register()
                            "
                            class="landing-button landing-button-gold"
                            @click="menuOpen = false"
                        >
                            Créer ma campagne
                        </Link>
                    </div>
                </nav>
            </div>
        </header>

        <main>
            <section
                class="landing-hero"
                aria-labelledby="landing-title"
            >
                <img
                    class="public-illustration"
                    src="/images/landing/parchment-map-bg.png"
                    alt=""
                />
                <div class="landing-shell landing-hero-grid">
                    <div class="landing-hero-copy">
                        <h1 id="landing-title">
                            Vos campagnes JDR, enfin au même endroit.
                        </h1>
                        <p>
                            Organisez vos personnages, vos quêtes et vos
                            séances. Gardez le fil de votre histoire d’une
                            partie à l’autre.
                        </p>
                        <div class="landing-actions">
                            <Link
                                :href="
                                    $page.props.auth.user
                                        ? dashboard()
                                        : register()
                                "
                                class="landing-button landing-button-gold"
                            >
                                Créer ma campagne
                            </Link>
                            <a
                                class="landing-button landing-button-outline"
                                href="#comment-ca-marche"
                            >
                                <span aria-hidden="true">▶</span>
                                Voir la démonstration
                            </a>
                        </div>
                    </div>
                    <img
                        class="landing-hero-image"
                        src="/images/landing/hero-campaigns.png"
                        width="1752"
                        height="897"
                        alt="Illustration de Chroniques avec une vue de campagne, des portraits de personnages et une fiche de quête."
                    />
                </div>
            </section>

            <section
                id="fonctionnalites"
                class="landing-night"
                aria-label="Fonctionnalités"
                tabindex="-1"
            >
                <ul class="landing-shell landing-features">
                    <li
                        v-for="feature in features"
                        :key="feature.title"
                        class="landing-item"
                    >
                        <svg
                            class="landing-icon"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path :d="feature.icon" />
                        </svg>
                        <div>
                            <h2>{{ feature.title }}</h2>
                            <p>{{ feature.description }}</p>
                        </div>
                    </li>
                </ul>
            </section>

            <section
                id="comment-ca-marche"
                class="landing-process"
                aria-labelledby="landing-process-title"
                tabindex="-1"
            >
                <img
                    class="public-illustration"
                    src="/images/landing/process-landscape-bg.png"
                    alt=""
                />
                <div class="landing-shell">
                    <h2
                        id="landing-process-title"
                        class="landing-section-title"
                    >
                        L’IA propose, vous décidez
                    </h2>
                    <p class="landing-process-note">
                        Aperçu de la génération de quêtes prévue dans
                        Chroniques.
                    </p>
                    <ol class="landing-steps">
                        <li
                            v-for="step in steps"
                            :key="step.title"
                            class="landing-item landing-card"
                        >
                            <svg
                                class="landing-icon"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path :d="step.icon" />
                            </svg>
                            <div>
                                <h3>{{ step.title }}</h3>
                                <p>{{ step.description }}</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <section
                id="tarifs"
                class="landing-night landing-pricing"
                aria-labelledby="landing-pricing-title"
                tabindex="-1"
            >
                <div class="landing-shell">
                    <h2
                        id="landing-pricing-title"
                        class="landing-section-title"
                    >
                        Tarifs
                    </h2>
                    <div class="landing-plans">
                        <article class="landing-item landing-card">
                            <svg
                                class="landing-icon"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    d="M3 21c3-6 6-9 11-13M5 16C3 8 9 4 21 3c-1 11-6 17-16 13Z"
                                />
                            </svg>
                            <div>
                                <h3>Gratuit</h3>
                                <p>
                                    L’essentiel pour créer et organiser vos
                                    campagnes de JDR.
                                </p>
                            </div>
                        </article>
                        <article
                            class="landing-item landing-card landing-card-pro"
                        >
                            <svg
                                class="landing-icon"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    d="m2 6 6 4 4-7 4 7 6-4-3 13H5L2 6Zm3 9h14"
                                />
                            </svg>
                            <div>
                                <h3>Pro</h3>
                                <p>Aucune offre Pro disponible actuellement.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <footer class="landing-night landing-footer">
            <nav aria-label="Informations légales">
                <Link href="/mentions-legales">Mentions légales</Link>
                <Link href="/mentions-legales">Confidentialité</Link>
                <Link href="/mentions-legales">Transparence IA</Link>
            </nav>
        </footer>
    </div>
</template>
