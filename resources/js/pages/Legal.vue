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
            <ul class="list-disc space-y-2 pl-6">
                <li>
                    Votre nom, adresse e-mail et mot de passe chiffré servent à
                    créer et sécuriser votre compte. Ils sont conservés tant que
                    le compte existe. Le mot de passe est haché par
                    l’application.
                </li>
                <li>
                    Les noms, descriptions, contextes de campagne, quêtes,
                    personnages et notes de séance que vous enregistrez servent
                    à gérer vos campagnes. Ils restent dans la base de données
                    jusqu’à leur suppression.
                </li>
                <li>
                    Les sessions de connexion et les jetons de réinitialisation
                    de mot de passe servent à l’authentification. Une session
                    inactive expire après 120 minutes selon la configuration par
                    défaut ; le nettoyage des sessions expirées dépend du
                    mécanisme Laravel de purge.
                </li>
                <li>
                    Pour choisir l’apparence, le site peut enregistrer votre
                    préférence dans le stockage local du navigateur et dans un
                    cookie nommé « appearance ». Le menu latéral peut aussi
                    enregistrer l’état ouvert ou fermé dans un cookie «
                    sidebar_state ».
                </li>
                <li>
                    Le cookie de session et le cookie de protection contre les
                    requêtes frauduleuses sont utilisés pour la connexion et la
                    sécurité. Ces traceurs servent au fonctionnement demandé par
                    le visiteur. Aucun outil de mesure d’audience ou de
                    publicité n’est configuré dans le code examiné.
                </li>
            </ul>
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
                également introduire une plainte auprès de l’Autorité de
                protection des données belge :
                <a
                    class="underline"
                    href="https://www.autoriteprotectiondonnees.be/citoyen/agir/introduire-une-plainte"
                    >introduire une plainte</a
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
