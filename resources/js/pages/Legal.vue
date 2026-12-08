<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Mentions légales et confidentialité" />
    <main class="mx-auto max-w-4xl space-y-8 p-6 md:p-10">
        <header class="space-y-2">
            <h1 class="text-3xl font-semibold">
                Mentions légales et confidentialité
            </h1>
            <p class="text-muted-foreground">Gestionnaire de campagnes JDR</p>
        </header>

        <section class="space-y-3">
            <h2 class="text-xl font-semibold">Mentions légales</h2>
            <p>
                Ce site est un projet gratuit réalisé par des étudiants de
                l’IFOSUP. Il ne représente pas une entreprise et ne vend aucun
                produit ou service.
            </p>
            <p>
                Équipe éditrice : les membres du groupe projet 2. Contact :
                adresse e-mail du groupe à compléter avant la mise en
                production.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-xl font-semibold">Vos données</h2>
            <p>
                Le site utilise les informations suivantes pour fournir ses
                fonctions :
            </p>
            <div class="overflow-x-auto">
                <table
                    class="w-full min-w-[700px] border-collapse text-left text-sm"
                >
                    <thead>
                        <tr class="border-b">
                            <th class="p-2">Pourquoi</th>
                            <th class="p-2">Données</th>
                            <th class="p-2">Base</th>
                            <th class="p-2">Durée</th>
                            <th class="p-2">Destinataire</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b align-top">
                            <td class="p-2">Créer et gérer votre compte</td>
                            <td class="p-2">Nom, e-mail, mot de passe haché</td>
                            <td class="p-2">
                                Fonctionnement du compte demandé par vous
                            </td>
                            <td class="p-2">
                                Jusqu’à la suppression du compte
                            </td>
                            <td class="p-2">
                                Application et base de données de l’hébergement
                            </td>
                        </tr>
                        <tr class="border-b align-top">
                            <td class="p-2">Gérer vos campagnes</td>
                            <td class="p-2">
                                Noms, rôles, contextes, descriptions, quêtes,
                                personnages et notes de séance
                            </td>
                            <td class="p-2">
                                Fonctionnement des campagnes demandé par leurs
                                membres
                            </td>
                            <td class="p-2">
                                Jusqu’à la suppression du contenu ou du compte.
                                La suppression d’un compte créateur peut être
                                bloquée tant que sa campagne existe.
                            </td>
                            <td class="p-2">
                                Application et base de données de l’hébergement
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
                                Session : validité de 120 minutes d’inactivité
                                par défaut. Jeton de réinitialisation : 60
                                minutes.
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
                                Préférence d’apparence dans le stockage local et
                                cookie `appearance` ; cookie `sidebar_state`
                            </td>
                            <td class="p-2">
                                Préférences d’interface choisies par vous
                            </td>
                            <td class="p-2">
                                Cookie `appearance` : 365 jours. `sidebar_state`
                                : 7 jours. Préférence locale jusqu’à effacement
                                du navigateur.
                            </td>
                            <td class="p-2">Navigateur de l’utilisateur</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p>
                Les données sont stockées par le serveur et la base de données
                configurés pour le déploiement. Le dépôt ne précise pas le
                fournisseur ni la durée de conservation des sauvegardes. Aucun
                service externe de génération par IA n’est actuellement appelé
                par le code.
            </p>
            <p>
                Vous pouvez modifier votre nom et votre adresse e-mail dans les
                paramètres, ou supprimer votre compte depuis la page de profil.
                La suppression du compte supprime aussi les données liées par
                des clés étrangères en cascade ; les campagnes dont vous êtes
                propriétaire peuvent empêcher cette suppression. Pour exercer
                vos droits ou poser une question, contactez le groupe à
                l’adresse indiquée dans les mentions légales. Vous pouvez
                consulter l’Autorité de protection des données belge pour
                connaître les modalités de plainte :
                <a
                    class="underline"
                    href="https://www.autoriteprotectiondonnees.be/citoyen/agir/introduire-une-plainte"
                    >informations de l’APD</a
                >.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-xl font-semibold">Intelligence artificielle</h2>
            <p>
                Le projet prévoit une fonction de génération de quêtes par IA,
                mais cette fonction n’est pas encore disponible. Aucune
                conversation ni donnée n’est actuellement envoyée à un modèle
                d’IA.
            </p>
        </section>
    </main>
</template>
