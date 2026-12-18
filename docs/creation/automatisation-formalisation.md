# Finalisation : automatisation des demandes de formalisation d'entreprise

Cahier des charges DC-KNOWING du 18/12/2026. Il **remplace** le parcours « espace client » de
`docs/creation/parcours-creation.md` pour cette première version.

## Principe

Le prospect remplit le formulaire existant (« Assistance à la formalisation » : page `/creation`
ou devis depuis « Mes devis » / `/nos-offres`) et le soumet. **Aucun troisième formulaire,
aucun compte, aucun espace client.** Toute la suite passe par e-mail.

1. Le cabinet reçoit sa notification habituelle ; la demande est enregistrée comme aujourd'hui.
2. **5 minutes après**, de façon asynchrone, le prospect reçoit un e-mail de confirmation
   (objet : « Nous avons bien reçu votre demande de formalisation – DC-KNOWING ») :
   remerciement, confirmation de réception, **liste des documents selon la forme juridique
   choisie** (configurable par forme), **sans aucun prix ni devis**.
3. Dans le même e-mail, les informations complémentaires à fournir, **sans redemander ce que le
   formulaire initial contient déjà** :
   - A. Configuration : unipersonnelle ou pluripersonnelle ; nombre d'associés ; répartition
     envisagée des parts ou actions.
   - B. Finances : capital social envisagé ; chiffre d'affaires annuel prévisionnel ; estimation
     du chiffre d'affaires mensuel.
   - C. Divers : dénomination sociale envisagée ; adresse du siège social ; autres précisions.
4. Le prospect est invité à **répondre directement à cet e-mail**, à une adresse de réception
   du cabinet à configurer, en joignant ses documents.
5. Le système détecte la réponse, retrouve la demande initiale, récupère le texte et les
   pièces jointes, les rattache au dossier et **notifie le cabinet**. Plusieurs réponses
   successives vont au même dossier. Le cabinet peut demander manuellement des pièces manquantes.
6. Le cabinet étudie le dossier et prépare l'offre financière lui-même : **aucun prix calculé
   ni envoyé automatiquement**.

## Statuts de suivi

Nouvelle demande reçue · Email de confirmation envoyé · En attente de réponse du prospect ·
Réponse reçue · Documents reçus · Dossier à examiner · Offre à préparer · Offre envoyée.

## Contraintes

- Ne pas modifier inutilement le formulaire ni le fonctionnement existants.
- Pas de compte, pas de connexion, pas de tarif, pas de devis automatique.
- Pas d'architecture SMTP complexe pour la réception ; réutiliser l'existant ; solution la
  plus simple compatible avec l'infrastructure (hébergement LWS).
- Délai de 5 minutes asynchrone, sans bloquer la soumission ; pas d'envoi en double ;
  gestion des erreurs d'envoi et des e-mails impossibles à rattacher.
- Périmètre : uniquement l'assistance à la formalisation (création d'entreprise), mais
  conception modulaire pour étendre plus tard à d'autres prestations.
