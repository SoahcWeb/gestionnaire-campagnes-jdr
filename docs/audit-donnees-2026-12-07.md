# Audit du schéma de données — 7 décembre 2026

État vérifié sur `main` récupéré depuis `origin` : `248ee29` (merge de la PR #5). La branche locale `Antoine` pointe sur le même commit. Le seul changement local préexistant observé est la suppression de `.env.example` ; il n’a pas été modifié.

## Champs existants et écarts V1

| Entité                                 | Champs et relations présents                                                                                                                                                                      | Manques / décisions                                                                                                                                                                                                |
| -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `Campaign`                             | `id`, `created_by` nullable, `name` (120), `context` nullable, `description` nullable, timestamps. Relations `creator`, `members`, `quests`, `characters`, `gameSessions`.                        | `game_type` et `status` absents de la table, du modèle et du contrôleur. Les vues Vue déclarent déjà ces props facultatives, mais le contrôleur ne les transmet pas. Valeurs et caractère obligatoire à confirmer. |
| `campaign_user` / `CampaignMembership` | Pivot existant : `id`, `campaign_id`, `user_id`, `role`, timestamps ; unicité `(campaign_id, user_id)`. Rôles `game_master` / `player`. Relations `belongsToMany` utilisent `CampaignMembership`. | Aucun pivot ni relation supplémentaire à créer.                                                                                                                                                                    |
| `Quest`                                | `id`, `campaign_id`, `title`, `summary` nullable, `status` (`proposed` / `saved`, défaut `proposed`), timestamps. Relation `campaign`; `Campaign::quests()`.                                      | Pas de stockage pour prompt/contexte de génération, inputs, objectif, étapes ou récompense. Définir les propriétés à conserver au brouillon et le statut final souhaité.                                           |
| `Character`                            | `id`, `campaign_id`, `name`, `description` nullable, timestamps. Relation `campaign`; `Campaign::characters()`.                                                                                   | Aucun écart identifié par rapport au périmètre fourni.                                                                                                                                                             |
| `GameSession`                          | `id`, `campaign_id`, `played_at`, `notes` nullable, timestamps. Relation `campaign`; `Campaign::gameSessions()`.                                                                                  | Aucun écart identifié par rapport au périmètre fourni.                                                                                                                                                             |

## Migrations et graines

- `2026_11_24_000000_create_campaigns_and_memberships_tables` crée ou complète `campaigns`, puis crée `campaign_user` si absent. C’est la migration qui porte le pivot et sa contrainte unique.
- `2026_11_24_000001_create_campaigns_table` est une migration de compatibilité : elle ne fait rien si `campaigns` existe déjà et ne crée pas de deuxième pivot.
- `2026_11_24_000002` à `000004` créent respectivement `quests`, `characters`, `game_sessions`, avec une FK `campaign_id` en cascade.
- `2026_11_24_000005` complète `context` uniquement s’il manque.
- `DatabaseSeeder` crée des utilisateurs de démonstration et une campagne, puis rattache MJ et joueur avec `syncWithoutDetaching`. Aucune graine de quête, personnage ou session n’est présente. La seule factory trouvée est `UserFactory`.
- La configuration utilise SQLite par défaut. Aucun fichier de base SQLite n’est suivi dans `database/`; l’état d’une base locale n’a donc pas été inspecté.

## Contrat minimal proposé pour validation

| Champ                 | Proposition                                                                                                                                                                              | Validation requise                                                                                                                                       |
| --------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `campaigns.game_type` | Chaîne nullable pendant la transition, avec « Autre » comme valeur permise côté formulaire. Stocker le libellé libre si « Autre » est choisi.                                            | Confirmer la liste des types connus et si le champ devient requis. Éviter un `enum` SQL afin de garder « Autre » et les types futurs compatibles SQLite. |
| `campaigns.status`    | Chaîne avec valeurs métier contrôlées par l’application. Proposition à discuter : `active`, `archived`.                                                                                  | Confirmer si un état initial `draft` est nécessaire et les noms exacts.                                                                                  |
| `quests`              | Garder `campaign_id`, `title`, `summary`, `status`; ajouter `prompt` texte nullable, `inputs` JSON nullable, `objective` texte nullable, `steps` JSON nullable, `reward` texte nullable. | Confirmer les champs nécessaires au brouillon généré et si `context` est distinct de `prompt`/`inputs`.                                                  |
| `quests.status`       | Conserver les valeurs déjà utilisées `proposed` et `saved` pour ne pas casser les vues.                                                                                                  | Confirmer si `proposed` signifie bien brouillon et si d’autres états sont requis.                                                                        |

Pour SQLite, `inputs` peut être un objet JSON et `steps` une liste JSON ordonnée ; Laravel peut les caster en `array`. Exemple de contrat : `inputs = {"context": "...", "constraints": ["..."]}` et `steps = [{"title": "...", "description": "..."}]`. Ce format permet d’ajouter des détails sans colonnes par étape, mais le schéma interne doit être partagé avec l’équipe.

## Plan incrémental après accord

1. Confirmer les valeurs de `game_type` et `Campaign.status`, ainsi que les champs du brouillon de quête.
2. Ajouter une migration additive et idempotente qui vérifie les colonnes manquantes ; ne pas recréer `campaign_user` ni les relations existantes.
3. Mettre à jour `Campaign`/`Quest`, les validations, les props Inertia et les formulaires concernés, puis adapter les graines sans remplacer les identifiants de démo existants.
4. Vérifier les migrations et clés étrangères sur une base SQLite locale propre. Ne pas versionner le fichier SQLite.

## Points à partager avec Jonathan et Aurélien

1. `game_type` : liste des libellés, valeur « Autre », obligatoire ou facultatif ?
2. `Campaign.status` : valeurs exactes et état par défaut ?
3. Brouillon Quest : `prompt` et `inputs` suffisent-ils à conserver les entrées, et valide-t-on `objective`, `steps` (liste JSON) et `reward` ?
4. Quest : les statuts actuels `proposed` / `saved` couvrent-ils le flux visé ?
