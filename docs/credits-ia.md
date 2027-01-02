# Journal et crédits IA

Le journal conserve une ligne par tentative HTTP vers OpenRouter, en texte ou en image. Il enregistre les métadonnées de mesure et les relations utiles, sans clé, saisie, contenu généré ni message brut du fournisseur. Les tokens et montants sont lus dans `usage`. Un champ absent demeure `NULL` en base, et un zéro renvoyé est conservé. Le coût est enregistré en USD avec douze décimales de stockage. Le modèle demandé reste affiché lorsque le fournisseur ne renvoie pas le modèle utilisé.

## Politique de crédits

- Bronze reçoit 100 crédits, Argent 600, Or 1 800 par mois civil UTC. Les comptes existants et nouveaux commencent en Bronze. Aucun solde inutilisé n’est reporté.
- Le barème partagé entre Laravel et Vue facture 3 crédits pour un lieu, 5 pour une quête ou un appel de génération de PNJ ou de fiche de jeu, et 40 pour une campagne. Un lot de PNJ compte pour un appel. Une illustration en qualité `low` et résolution `1K` coûte 25 crédits. Les autres configurations d’image coûtent 60. La création manuelle ne consomme aucun crédit.
- Le serveur réserve les crédits et crée l’entrée en cours dans une transaction qui se termine avant l’envoi. Une mise à jour conditionnelle du compteur empêche deux demandes d’utiliser le même solde. Une demande refusée localement ne produit ni appel OpenRouter ni ligne fournisseur.
- Une réponse décodable au niveau du client OpenRouter confirme la réservation. Une panne, un refus fournisseur ou une réponse invalide au niveau du client restitue les crédits au mois de la réservation. Le coût fournisseur reste renseigné s’il a été renvoyé, même après restitution. La validation métier qui suit la réception d’une proposition structurée ne modifie pas le résultat de la tentative fournisseur.
- Un changement de palier par l’administrateur est journalisé. Il applique immédiatement le nouveau plafond, déduction faite des crédits consommés ou réservés du mois. Si la consommation dépasse le plafond réduit, le solde disponible reste à zéro jusqu’à une restitution, un changement de palier ou le mois suivant.
- Le compteur de crédits est indépendant de la dépense OpenRouter. Les paliers sont attribués par l’administrateur. Aucun paiement, abonnement ni achat de recharge n’est actif.

L’administration affiche les dates en UTC. Les totaux excluent les mesures inconnues et indiquent combien d’appels n’avaient pas de mesure. Le plafond technique global des illustrations reste applicable en complément du quota du compte.

Lors de la suppression d’un compte, son compteur mensuel disparaît et les références au compte sont retirées du journal technique et de l’historique des paliers. Les montants restent disponibles dans les agrégats. La durée de conservation de ces journaux doit être arrêtée par l’équipe avant la publication.

## Démonstration des erreurs

Sur une instance isolée, configurer `APP_ENV=demo`, `AI_DEMO_ENABLED=true` et `APP_DEBUG=false`. Laisser `OPENROUTER_API_KEY` vide. Un administrateur sélectionne un scénario sur `/admin`, puis utilise la génération texte ou image dans la même session. Le scénario peut être réutilisé ou désactivé depuis l’administration. Une session standard et un environnement de démonstration sans scénario refusent la génération. Dans l’environnement `demo`, aucun scénario ni état du réglage n’autorise un envoi au fournisseur. Les simulations n’écrivent ni appel, ni coût, ni mouvement de crédit.

## Projections et conversion

Le tableau reprend les filtres UTC et modèle du journal. Les moyennes par type divisent le coût connu par le nombre d’appels mesurés. Les coûts d’échecs réellement mesurés sont inclus. La projection suppose le même mélange d’usages que pendant la période et un quota mensuel utilisé intégralement. Elle multiplie le quota par le rapport entre le coût fournisseur observé et les crédits débités. Il faut trois réussites mesurées au minimum et aucun coût manquant parmi les tentatives terminées étudiées.

Configurer `AI_USD_TO_EUR` avec le nombre d’euros par dollar américain et documenter la date et la source du taux dans le dossier. Aucun taux par défaut n’est injecté. Le coût EUR multiplie le coût USD par ce taux. Pour un palier payant, la marge affichée retranche seulement ce coût IA du prix mensuel proposé. Elle ne comptabilise ni taxes, ni hébergement, ni autres charges. Les prix de vitrine et les projections utilisent les mêmes montants.

Le taux de référence publié le **31 décembre 2026** était de **1 EUR = 1,0585 USD**. La configuration locale utilise son inverse, `AI_USD_TO_EUR=0.944733112896` (1 ÷ 1,0585, arrondi à douze décimales). Le tableau convertit les projections avec la formule `coût EUR = coût USD × AI_USD_TO_EUR`. Ce taux est fixe jusqu’à sa mise à jour dans la configuration. [Banque centrale européenne, taux de change de référence de l’euro pour le dollar américain, tableau de décembre 2026](https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/eurofxref-graph-usd.en.html#dec-2026).

## Réconciliation après interruption

L’application marque la tentative d’envoi en base avant toute requête réseau. Une réservation ancienne sans ce marqueur peut être restituée par `php artisan ai:reconcile` après dix minutes. La tâche est planifiée toutes les cinq minutes si le scheduler Laravel est actif. Une réservation dont l’envoi a commencé, y compris les anciennes réservations migrées, exige une vérification opérateur. Identifier l’appel dans l’historique, vérifier le résultat auprès du fournisseur, puis exécuter `php artisan ai:reconcile ID --decision=refund` ou `--decision=keep` et confirmer. Conserver la réservation en attente si le résultat reste indéterminé. La commande ne relance aucun appel, ne crée aucune mesure et ne débite rien de plus. Le règlement normal et la réconciliation effectuent une transition conditionnelle depuis l’état en cours, ce qui empêche un double remboursement.
