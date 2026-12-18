# Illustrations avec OpenRouter

Chroniques réutilise la clé du serveur et possède une configuration indépendante
pour ses deux modèles. Les valeurs sont à renseigner dans le `.env` local.

```dotenv
OPENROUTER_API_KEY=
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1
OPENROUTER_MODEL=deepseek/deepseek-v4.1-flash-1017
OPENROUTER_IMAGE_MODEL=black-forest-labs/flux-3-1-image
OPENROUTER_IMAGE_QUALITY=low
OPENROUTER_IMAGE_RESOLUTION=1K
```

Le modèle texte utilise Chat Completions. Le modèle d’image utilise l’API dédiée
`POST /api/v1/images`. `quality` et `resolution` sont des champs à la racine
du corps JSON. FLUX 3.1 Image accepte `low` et `high`, ainsi que les résolutions
`1K`, `1.5K`, `2K`, `2.5K`, `3.5K` et `4K`. Si vous changez de modèle,
choisissez des paramètres compatibles avec ses capacités, notamment les ratios
16:9 et 3:2 et le retour base64. Après une modification de configuration,
exécutez `php artisan config:clear`.

FLUX 3.1 Image est proposé à 0,0075 USD par image en `low` / `1K`, tarif consulté le
16 décembre 2026. Vérifiez le tarif associé à la clé et au modèle avant une
génération réelle. Le projet limite les appels à une image par demande et à six
tentatives sur une fenêtre de 24 heures pour cette installation avec un cache
partagé. Un verrou exclut les générations simultanées. Chaque tentative nécessite
une confirmation et une erreur ne relance aucun appel. La requête demande
explicitement une image base64. En cas d’échec HTTP, le journal Laravel conserve
le statut réel, le code d’erreur OpenRouter et un message expurgé. L’interface
affiche le statut et une indication adaptée à l’erreur. Le journal enregistre
aussi le coût si le fournisseur le retourne. Ces limites ne constituent pas
un plafond global de dépense pour la clé.

[Tarif et paramètres de FLUX 3.1 Image](https://openrouter.ai/black-forest-labs/flux-3-1-image) ·
[Format de l’API d’images](https://openrouter.ai/blog/tutorials/image-generation/)

## Prévisualisation et confidentialité

Le navigateur reçoit un seul fichier PNG, JPEG ou WebP via une réponse privée
sans cache. L’aperçu reste en mémoire dans la page. Fermer le panneau ou
recharger la page le libère. Aucun fichier temporaire serveur ni URL publique
n’est créé. L’enregistrement utilise les champs d’importation existants et
conserve la carte ou l’image précédente jusqu’au succès. Les routes de lecture
existantes continuent de contrôler l’accès aux fichiers privés.

La campagne utilise l’emplacement existant de la carte. Pour les quêtes,
OpenRouter reçoit le résumé joueur et peut recevoir le nom du lieu associé.
L’application exclut les notes privées et la description détaillée de la quête.
Utilisez les indications artistiques pour ajouter des précisions visuelles
destinées à l’illustration.

## Vérification

1. Lancez le projet avec `composer dev`.
2. Ouvrez la création ou les paramètres d’une campagne, puis la section **Carte
   de campagne**. Importez un fichier local ou ouvrez le panneau **Générer une
   image**. Pour un essai local, exercez l’import et la sélection sans confirmer
   une génération réelle.
3. Créez un lieu et ouvrez son onglet **Image**. Sur un lieu existant, testez
   aussi les deux boutons en haut à droite du cadre. Importez un fichier,
   annulez, puis recommencez et enregistrez. Rechargez la fiche.
4. Répétez sur le formulaire d’une quête puis sur la fiche d’une quête publiée,
   dans **Modifier l’image de la quête**. Avec un compte joueur, vérifiez que
   seules les images accessibles selon les permissions existantes s’affichent.
5. Testez les chemins de génération avec la suite simulée ci-dessous. Pour
   vérifier une génération dans le navigateur sans consommer de crédit,
   interceptez le POST local `/campaigns/.../images/.../generate` avec un
   outil de test navigateur et renvoyez un PNG local avec `Content-Type: image/png`.

```sh
php artisan test --filter CampaignImageGenerationTest
node --test --test-isolation=none tests/Frontend/campaignImages.test.mjs
```
