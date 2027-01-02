# Journal et crédits IA

Le journal conserve une ligne par tentative HTTP vers OpenRouter, en texte ou en image. Il enregistre les métadonnées de mesure et les relations utiles, sans clé, saisie, contenu généré ni message brut du fournisseur. Les tokens et montants sont lus dans `usage`. Un champ absent demeure `NULL` en base, et un zéro renvoyé est conservé. Le coût est enregistré en USD avec douze décimales de stockage. Le modèle demandé reste affiché lorsque le fournisseur ne renvoie pas le modèle utilisé.

## Politique de crédits

- Bronze reçoit 100 crédits, Argent 600, Or 1 800 par mois civil UTC. Les comptes existants et nouveaux commencent en Bronze. Aucun solde inutilisé n’est reporté.
- Le barème partagé entre Laravel et Vue facture 3 crédits pour un lieu, 5 pour une quête ou un appel de génération de PNJ ou de fiche de jeu, et 40 pour une campagne. Un lot de PNJ compte pour un appel. Une illustration en qualité `low` et résolution `1K` coûte 25 crédits. Les autres configurations d’image coûtent 60. La création manuelle ne consomme aucun crédit.
- Le serveur réserve les crédits et crée l’entrée en cours dans une transaction qui se termine avant l’envoi. Une mise à jour conditionnelle du compteur empêche deux demandes d’utiliser le même solde. Une demande refusée localement ne produit ni appel OpenRouter ni ligne fournisseur.
- Une réponse décodable au niveau du client OpenRouter confirme la réservation. Une panne, un refus fournisseur ou une réponse invalide au niveau du client restitue les crédits au mois de la réservation. Le coût fournisseur reste renseigné s’il a été renvoyé, même après restitution. La validation métier qui suit la réception d’une proposition structurée ne modifie pas le résultat de la tentative fournisseur. Un arrêt brutal du processus peut laisser une réservation en cours dans l’historique. Elle n’est pas restituée automatiquement puisque le résultat réel de l’appel est alors inconnu.
- Un changement de palier par l’administrateur est journalisé. Il applique immédiatement le nouveau plafond, déduction faite des crédits consommés ou réservés du mois. Si la consommation dépasse le plafond réduit, le solde disponible reste à zéro jusqu’à une restitution, un changement de palier ou le mois suivant.
- Le compteur de crédits est indépendant de la dépense OpenRouter. Les paliers sont attribués par l’administrateur. Aucun paiement, abonnement ni achat de recharge n’est actif.

L’administration affiche les dates en UTC. Les totaux excluent les mesures inconnues et indiquent combien d’appels n’avaient pas de mesure. Le plafond technique global des illustrations reste applicable en complément du quota du compte.

Lors de la suppression d’un compte, son compteur mensuel disparaît et les références au compte sont retirées du journal technique et de l’historique des paliers. Les montants restent disponibles dans les agrégats. La durée de conservation de ces journaux doit être arrêtée par l’équipe avant la publication.
