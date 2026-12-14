<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Bot, Database, GraduationCap, House, Scale } from '@lucide/vue';
import { home } from '@/routes';

const sections = [
    { id: 'mentions-legales', label: 'Mentions légales', icon: Scale },
    { id: 'vos-donnees', label: 'Vos données', icon: Database },
    {
        id: 'intelligence-artificielle',
        label: 'Intelligence artificielle',
        icon: Bot,
    },
];
</script>

<template>
    <Head title="Mentions légales et confidentialité" />
    <div class="chronicles-public chronicles-legal">
        <aside class="chronicles-night chronicles-legal-sidebar">
            <img
                class="public-illustration"
                src="/images/shared/night-map-panel.png"
                alt=""
            />
            <Link :href="home()" class="chronicles-brand">
                <img src="/images/landing/logo-dragon.png" alt="" />
                <span>Chroniques</span>
            </Link>
            <div class="chronicles-ornament" aria-hidden="true">✧</div>
            <nav aria-label="Sommaire">
                <Link :href="home()">
                    <House aria-hidden="true" /> Accueil
                </Link>
                <a
                    v-for="section in sections"
                    :key="section.id"
                    :href="'#' + section.id"
                >
                    <component :is="section.icon" aria-hidden="true" />
                    {{ section.label }}
                </a>
            </nav>
        </aside>

        <main class="chronicles-paper chronicles-legal-content space-y-8">
            <img
                class="public-illustration"
                src="/images/landing/parchment-map-bg.png"
                alt=""
            />
            <img
                class="public-illustration public-illustration-bottom"
                src="/images/landing/parchment-map-bg.png"
                alt=""
            />
            <nav aria-label="Fil d’Ariane" class="chronicles-breadcrumb">
                <Link :href="home()">
                    <House aria-hidden="true" /> Accueil
                </Link>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Mentions légales</span>
            </nav>
            <header class="space-y-2">
                <h1>Mentions légales et confidentialité</h1>
                <p>Gestionnaire de campagnes JDR</p>
                <div class="chronicles-ornament" aria-hidden="true">✧</div>
            </header>

            <p class="chronicles-legal-intro">
                <GraduationCap aria-hidden="true" />
                <span>
                    Ce site est un projet gratuit réalisé par des étudiants de
                    l’IFOSUP. Il ne représente pas une entreprise et ne vend
                    aucun produit ou service.
                </span>
            </p>

            <section id="mentions-legales" class="space-y-3">
                <h2><Scale aria-hidden="true" /> Mentions légales</h2>
                <p>
                    Équipe éditrice : les membres du groupe projet 2. Contact :
                    adresse e-mail du groupe à compléter avant la mise en
                    production.
                </p>
            </section>

            <section id="vos-donnees" class="space-y-3">
                <h2><Database aria-hidden="true" /> Vos données</h2>
                <p>
                    Le site utilise les informations suivantes pour fournir ses
                    fonctions :
                </p>
                <p id="table-scroll-help" class="chronicles-table-help">
                    Faites défiler le tableau horizontalement pour lire toutes
                    les colonnes.
                </p>
                <div
                    class="chronicles-table"
                    role="region"
                    aria-label="Tableau des données"
                    aria-describedby="table-scroll-help"
                    tabindex="0"
                >
                    <table
                        class="w-full min-w-[700px] border-collapse text-left text-sm"
                    >
                        <thead>
                            <tr class="border-b">
                                <th scope="col" class="p-2">Pourquoi</th>
                                <th scope="col" class="p-2">Données</th>
                                <th scope="col" class="p-2">Base</th>
                                <th scope="col" class="p-2">Durée</th>
                                <th scope="col" class="p-2">Destinataire</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b align-top">
                                <td class="p-2">Créer et gérer votre compte</td>
                                <td class="p-2">
                                    Nom, e-mail, mot de passe haché
                                </td>
                                <td class="p-2">
                                    Fonctionnement du compte demandé par vous
                                </td>
                                <td class="p-2">
                                    Jusqu’à la suppression du compte
                                </td>
                                <td class="p-2">
                                    Application et base de données de
                                    l’hébergement
                                </td>
                            </tr>
                            <tr class="border-b align-top">
                                <td class="p-2">Gérer vos campagnes</td>
                                <td class="p-2">
                                    Noms, rôles, contextes, descriptions,
                                    quêtes, personnages et notes de séance
                                </td>
                                <td class="p-2">
                                    Fonctionnement des campagnes demandé par
                                    leurs membres
                                </td>
                                <td class="p-2">
                                    Jusqu’à la suppression du contenu ou du
                                    compte. La suppression d’un compte créateur
                                    peut être bloquée tant que sa campagne
                                    existe.
                                </td>
                                <td class="p-2">
                                    Application et base de données de
                                    l’hébergement
                                </td>
                            </tr>
                            <tr class="border-b align-top">
                                <td class="p-2">
                                    Générer un brouillon de quête
                                </td>
                                <td class="p-2">
                                    Objectif et contexte facultatif saisis par
                                    le MJ ; le contexte peut contenir des
                                    données personnelles. Le code n’ajoute pas
                                    l’e-mail, l’identifiant du compte ou le nom
                                    de la campagne au prompt.
                                </td>
                                <td class="p-2">Fonction demandée par le MJ</td>
                                <td class="p-2">
                                    Brouillon temporaire dans la session. Il
                                    n’est conservé comme quête qu’après
                                    enregistrement explicite ; aucune échéance
                                    automatique n’est configurée pour une quête
                                    enregistrée.
                                </td>
                                <td class="p-2">
                                    Application ; OpenRouter puis le fournisseur
                                    aval retenu pour le modèle
                                </td>
                            </tr>
                            <tr class="border-b align-top">
                                <td class="p-2">Connexion et sécurité</td>
                                <td class="p-2">
                                    Cookie de session, cookie CSRF, données de
                                    session et jeton de réinitialisation
                                </td>
                                <td class="p-2">
                                    Authentification demandée et sécurisation du
                                    service
                                </td>
                                <td class="p-2">
                                    Session : validité de 120 minutes
                                    d’inactivité par défaut. Jeton de
                                    réinitialisation : 60 minutes.
                                </td>
                                <td class="p-2">
                                    Application et stockage de session de
                                    l’hébergement
                                </td>
                            </tr>
                            <tr class="align-top">
                                <td class="p-2">
                                    Mémoriser l’apparence et l’état du menu
                                </td>
                                <td class="p-2">
                                    Préférence d’apparence dans le stockage
                                    local et cookie `appearance` ; cookie
                                    `sidebar_state`
                                </td>
                                <td class="p-2">
                                    Préférences d’interface choisies par vous
                                </td>
                                <td class="p-2">
                                    Cookie `appearance` : 365 jours.
                                    `sidebar_state` : 7 jours. Préférence locale
                                    jusqu’à effacement du navigateur.
                                </td>
                                <td class="p-2">Navigateur de l’utilisateur</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p>
                    Les données sont stockées par le serveur et la base de
                    données configurés pour le déploiement. Le dépôt ne précise
                    pas le fournisseur ni la durée de conservation des
                    sauvegardes. L’application ne conserve pas d’historique des
                    échanges avec le modèle.
                </p>
                <p>
                    Vous pouvez modifier votre nom et votre adresse e-mail dans
                    les paramètres, ou supprimer votre compte depuis la page de
                    profil. La suppression du compte supprime aussi les données
                    liées par des clés étrangères en cascade ; les campagnes
                    dont vous êtes propriétaire peuvent empêcher cette
                    suppression. Pour exercer vos droits ou poser une question,
                    contactez le groupe à l’adresse indiquée dans les mentions
                    légales. Vous pouvez consulter l’Autorité de protection des
                    données belge pour connaître les modalités de plainte :
                    <a
                        class="underline"
                        href="https://www.autoriteprotectiondonnees.be/citoyen/agir/introduire-une-plainte"
                        >informations de l’APD</a
                    >.
                </p>
            </section>

            <section id="intelligence-artificielle" class="space-y-3">
                <h2><Bot aria-hidden="true" /> Intelligence artificielle</h2>
                <p>
                    La génération réelle est désactivée par défaut et ne doit
                    être activée qu’après validation du fournisseur et du budget
                    par l’équipe. Il n’existe pas de mode de simulation de
                    génération. La configuration effective du déploiement doit
                    être vérifiée par l’équipe.
                </p>
                <p>
                    Lorsque le mode réel est activé, le MJ demande un brouillon
                    et fournit un objectif ainsi qu’un contexte facultatif. Ces
                    champs sont transmis à OpenRouter avec le modèle configuré
                    <code>openai/gpt-6-luna</code>. Le MJ doit relire et peut
                    modifier le résultat ; la quête n’est créée que lorsqu’il
                    choisit explicitement de l’enregistrer. Un brouillon non
                    enregistré est temporaire dans la session. Dans
                    l’application, les prompts ne sont pas ajoutés à un
                    historique IA.
                </p>
                <p>
                    OpenRouter transmet les demandes au fournisseur du modèle.
                    Son routage peut choisir différents fournisseurs aval ; sa
                    politique indique que ceux-ci peuvent conserver ou utiliser
                    les entrées et sorties selon leurs propres conditions,
                    notamment pour améliorer ou entraîner leurs modèles.
                    L’application ne fixe actuellement ni exigence de
                    conservation nulle ni exclusion des fournisseurs qui
                    collectent des données. Nous n’avons pas vérifié le
                    fournisseur effectivement retenu, son lieu de traitement, sa
                    durée de conservation ni les garanties applicables au
                    déploiement. Évitez donc de saisir des données sensibles ou
                    des informations personnelles qui ne sont pas nécessaires.
                    Consultez la
                    <a class="underline" href="https://openrouter.ai/privacy"
                        >politique de confidentialité d’OpenRouter</a
                    >
                    et sa
                    <a
                        class="underline"
                        href="https://openrouter.ai/docs/guides/routing/provider-selection"
                        >documentation sur le routage des fournisseurs</a
                    >.
                </p>
            </section>
        </main>
    </div>
</template>
