# Fiche légale de Gestionnaire de campagnes JDR

État de l’analyse : 8 décembre 2026. Le dépôt ne donne pas les noms des étudiants, leur adresse de contact ni le fournisseur d’hébergement. Ces renseignements sont à compléter avant la mise en production.

| La question | Notre réponse | Notre case dans l’arbre | La preuve |
| --- | --- | --- | --- |
| 1. Qui édite le site ? | Un groupe d’étudiants de l’IFOSUP, projet gratuit sans vente. Les noms et l’adresse e-mail réellement lue par le groupe restent à compléter. | Site de projet d’école, pas une entreprise : noms et e-mail. | `resources/js/pages/Legal.vue:18-25` affiche les informations provisoires. La composition du groupe et son adresse doivent être confirmées par le groupe avant publication. |
| 2. Que dépose ou lit le site sur l’appareil du visiteur ? | Cookies de session et CSRF ; cookies `appearance` (365 jours) et `sidebar_state` (7 jours) ; la préférence d’apparence est aussi conservée dans `localStorage`. Aucun script de mesure ou publicité n’a été trouvé dans le code examiné. | Le site utilise des traceurs. Session et CSRF servent à la connexion et à la sécurité ; apparence et état du menu sont des préférences facultatives à confirmer avec F12 en production. Pas de bannière de mesure/publicité identifiée dans le dépôt. | `config/session.php:35, 124-136` ; `bootstrap/app.php:19-26` ; `app/Http/Middleware/HandleInertiaRequests.php:51` ; `app/Http/Middleware/HandleAppearance.php:19` ; `resources/js/composables/useAppearance.ts:33-56, 83-114` ; `resources/js/components/ui/sidebar/utils.ts:4-5` ; `resources/js/components/ui/sidebar/SidebarProvider.vue:28-34`. F12 production à faire après déploiement. |
| 3. Quelles données sur des personnes ? | Compte (nom, e-mail, mot de passe haché), sessions et jetons temporaires ; membres, campagnes et contenu saisi (contexte, quêtes, personnages, notes). | Données personnelles : politique de confidentialité, finalités, base, durée et destinataires. | `database/migrations/0001_01_01_000000_create_users_table.php:14-37` ; `database/migrations/2026_11_24_000000_create_campaigns_and_memberships_tables.php:13-40` ; `database/migrations/2026_11_24_000002_create_quests_table.php:11-21` ; `database/migrations/2026_11_24_000003_create_characters_table.php:11-20` ; `database/migrations/2026_11_24_000004_create_game_sessions_table.php:11-21`. |
| 4. Un modèle parle ou génère ? | Non actuellement. La route de génération répond HTTP 501 ; aucun fournisseur de modèle n’est appelé. | Pas de modèle en fonctionnement. Si la fonction est activée, réévaluer les obligations et afficher « Vous parlez à une IA » avant le premier message. | `app/Http/Controllers/CampaignController.php:113-118` ; `README.md:65-66`. |
| 5. Le site vend-il en ligne ? | Non. Le projet est gratuit et ne prend aucune commande ni paiement. | Pas de vente en ligne. | `routes/web.php` ne définit aucune route de commande ou de paiement ; `resources/js/pages/Legal.vue`, section Mentions légales (à confirmer par le groupe). |

## Nos traitements

| Pourquoi | Quelles données | Sur quelle base | Combien de temps | Qui les reçoit |
| --- | --- | --- | --- | --- |
| Créer et gérer un compte | Nom, e-mail, mot de passe haché | Exécution du service demandé par l’utilisateur (base retenue : art. 6.1.b RGPD) | Jusqu’à la suppression du compte. La suppression peut échouer tant qu’une campagne créée par ce compte existe. | Application et base de données du déploiement ; hébergeur à identifier. |
| Enregistrer et partager les campagnes | Identifiant du compte, rôle, nom, contexte, description, quêtes, personnages, notes de séance | Exécution des fonctions de campagne demandées par ses membres (base retenue : art. 6.1.b RGPD) | Jusqu’à la suppression du contenu ou du compte. La clé `created_by` empêche la suppression d’un compte créateur tant que sa campagne existe. | Application et base de données du déploiement ; hébergeur à identifier. |
| Authentifier les membres et sécuriser les requêtes | Cookie/session ; selon le pilote de session, identifiant, adresse IP et agent utilisateur ; jeton CSRF ; jeton de réinitialisation | Exécution de la connexion demandée et intérêt légitime à protéger le service (art. 6.1.b et 6.1.f RGPD) | Session inactive : validité de 120 minutes par défaut (`config/session.php:35`) ; le nettoyage des lignes expirées dépend de Laravel. Jeton de réinitialisation : 60 minutes (`config/auth.php:95-100`). | Application et stockage de session du déploiement ; hébergeur à identifier. |
| Mémoriser les choix d’interface | Cookie `appearance` et `sidebar_state`, préférence `appearance` dans `localStorage` | Préférence choisie par l’utilisateur ; nécessité et base juridique à confirmer avant production | `appearance` : cookie 365 jours (`resources/js/composables/useAppearance.ts:33-40`). `sidebar_state` : 7 jours (`resources/js/components/ui/sidebar/utils.ts:4-5`). `localStorage` : jusqu’à effacement par l’utilisateur ou son navigateur. | Navigateur de l’utilisateur. |

Les bases juridiques ci-dessus sont celles retenues pour le devoir et doivent être validées par le groupe avant une mise en production. Aucun appel de modèle ni journal d’appels au modèle n’existe actuellement dans le code.

## Ce qu’on change dans l’application

- [x] Ajouter une page légale et son lien de pied de page sur l’accueil, les pages connectées et les pages d’authentification. Implémenté dans `routes/web.php`, `resources/js/components/AppFooter.vue`, `resources/js/layouts/app/AppSidebarLayout.vue`, `resources/js/layouts/auth/AuthSimpleLayout.vue` et `resources/js/pages/Welcome.vue`.
- [ ] Remplacer les coordonnées provisoires par les noms des membres et une adresse e-mail consultée. Issue GitHub à créer : « Compléter l’identité et le contact dans la page légale ». La composition du groupe et l’adresse ne sont pas dans le dépôt.
- [ ] Vérifier avec F12 les traceurs réellement posés en production et confirmer le statut des cookies d’apparence et de menu. Issue à créer si un traceur non nécessaire est trouvé.
- [ ] Avant d’activer l’IA, afficher « Vous parlez à une IA » avant la première interaction, puis documenter le fournisseur, les données transmises et leur durée. Issue à créer avant l’activation ; la génération est actuellement désactivée.

## Les promesses de notre page

| La promesse | Le fichier et la ligne, ou l’issue |
| --- | --- |
| Projet gratuit d’étudiants, sans vente | `resources/js/pages/Legal.vue:18-20` ; `routes/web.php` (aucune route de commande/paiement). À valider par le groupe. |
| Noms et e-mail de contact du groupe | À fournir par le groupe ; issue GitHub « Compléter l’identité et le contact dans la page légale » à créer. `resources/js/pages/Legal.vue:23-25` affiche actuellement qu’ils sont à compléter. |
| Le compte et les coordonnées peuvent être modifiés | `resources/js/pages/settings/Profile.vue` ; `app/Http/Controllers/Settings/ProfileController.php` (méthode `update`). |
| Suppression de compte disponible, sous réserve d’une campagne créée par ce compte | `resources/js/components/DeleteUser.vue` ; `app/Http/Controllers/Settings/ProfileController.php` (méthode `destroy`) ; `database/migrations/2026_11_24_000000_create_campaigns_and_memberships_tables.php` (`restrictOnDelete`). |
| Données de compte et de campagne nécessaires au service | `database/migrations/0001_01_01_000000_create_users_table.php` ; migrations `2026_11_24_000000` à `2026_11_24_000004`. |
| Cookies et stockage local listés dans la page | `config/session.php` ; `app/Http/Middleware/HandleInertiaRequests.php` ; `app/Http/Middleware/HandleAppearance.php` ; `resources/js/composables/useAppearance.ts` ; `resources/js/components/ui/sidebar/SidebarProvider.vue` et `utils.ts`. |
| Aucun outil de mesure ou publicité configuré dans le code examiné | Aucun script ou client de mesure/publicité trouvé sous `resources/`, `app/` ou `routes/` ; à vérifier avec F12 après déploiement. |
| Aucune donnée envoyée à un modèle actuellement | `app/Http/Controllers/CampaignController.php` (`generateQuest` répond 501) ; aucun client de modèle sous `app/` ou `resources/`. |
| Droit de contacter l’APD | Lien vers l’Autorité de protection des données dans `resources/js/pages/Legal.vue`, section « Vos données ». |

## Nos questions

- Les cookies `appearance` et `sidebar_state` et le stockage local de l’apparence sont-ils strictement nécessaires ? En attendant le contrôle F12 en production, la page les décrit et aucun traceur de mesure ou publicité n’est ajouté.
- Qui sont les membres du groupe et quelle adresse collective est réellement consultée ? En attendant, la page dit que les coordonnées sont à compléter ; elle ne doit pas être publiée telle quelle.
- Quel hébergeur, quelle région de stockage et quelle durée de conservation des sauvegardes seront utilisés ? Le dépôt ne permet pas de les établir.
- Si l’hébergement utilise un service de courriel, quels destinataires et quelles durées s’appliquent aux liens de réinitialisation ? La configuration locale expose le jeton pendant 60 minutes, mais le transport en production reste à identifier.
