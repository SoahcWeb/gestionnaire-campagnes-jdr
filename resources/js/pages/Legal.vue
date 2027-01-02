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
                <Link :href="home()"><House aria-hidden="true" /> Accueil</Link>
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
                <Link :href="home()"><House aria-hidden="true" /> Accueil</Link>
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
                    Avant la publication, l’équipe doit indiquer ici l’identité
                    du responsable du traitement et un contact permettant
                    d’exercer ses droits.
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
                                    compte. Les campagnes partagées sont
                                    transférées à un membre actif choisi par
                                    leur propriétaire avant la suppression du
                                    compte.
                                </td>
                                <td class="p-2">
                                    Application et base de données de
                                    l’hébergement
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
                    données configurés pour le déploiement. L’équipe doit
                    préciser ici l’hébergeur, les lieux de traitement et la
                    durée de conservation des sauvegardes.
                </p>
                <p>
                    Vous pouvez modifier votre nom et votre adresse e-mail dans
                    les paramètres, ou supprimer votre compte depuis la page de
                    profil. L’écran de confirmation indique les campagnes
                    supprimées avec leurs contenus et médias et les campagnes
                    transférées à un membre actif. Les adhésions du compte sont
                    supprimées. Pour exercer vos droits ou poser une question,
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
                    La génération de texte ou d’images envoie à OpenRouter les
                    indications fournies et les éléments utiles de la campagne,
                    du lieu ou de la quête. Pour une image de quête, le contexte
                    comprend le résumé destiné aux joueurs et peut inclure le
                    nom du lieu associé. L’aperçu d’une image reste dans le
                    navigateur jusqu’à son enregistrement dans la campagne. Les
                    notes privées, secrets et notes internes des quêtes ne sont
                    pas envoyés comme contexte des PNJ. Les indications que vous
                    saisissez pour une génération sont transmises : évitez toute
                    donnée personnelle ou sensible.
                </p>
                <p>
                    OpenRouter peut transmettre la demande au fournisseur du
                    modèle. L’équipe doit vérifier et documenter les
                    destinataires effectivement utilisés, les durées de
                    conservation et les garanties des éventuels transferts
                    internationaux. La génération est facultative. Relisez les
                    résultats avant sauvegarde. Les contenus issus du parcours
                    IA sont identifiés sur leurs fiches.
                </p>
                <p>
                    Chroniques enregistre des métadonnées d’usage pour suivre
                    les coûts IA et appliquer les quotas. Le journal conserve la
                    date, le modèle, la durée, le résultat et les mesures de
                    consommation disponibles. Les saisies et les réponses IA ne
                    figurent pas dans ce journal. Les références au compte en
                    sont retirées lors de sa suppression. L’équipe doit préciser
                    la durée de conservation de ces métadonnées.
                </p>
            </section>
        </main>
    </div>
</template>
