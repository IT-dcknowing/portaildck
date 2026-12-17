# Création d'entreprise : traitement des dossiers dans le back-office

Ce guide s'adresse aux conseillers du cabinet. Il complète la spécification
`docs/creation/parcours-creation.md` (§4 paiements, §5 statuts et relances, §6 back-office).

Menu **Création d'entreprise** dans `/admin` (route `admin.creations.index`).

## 1. Avant de commencer : « Mon profil »

Menu **Mon profil** (`/admin/profil`) : renseignez votre **nom**, votre **WhatsApp**
(format `+225 07 …`) et une **photo**. Le client les voit dans son espace de suivi :
c'est ce qui lui montre qu'un humain suit son dossier.

La photo est recadrée en carré (480 × 480), convertie en WebP et enregistrée dans
`public/medias/conseillers/` (dossier public, non versionné, à sauvegarder avec les autres médias).
`users.photo` contient le chemin public (`/medias/conseillers/…webp`).

## 2. La liste des dossiers

- Compteurs par statut en haut (cliquables).
- Filtres : statut, conseiller (dont **Sans conseiller**), recherche sur la référence,
  le nom, l'e-mail ou la dénomination.
- Colonnes : référence, client, forme, conseiller, statut, dernière activité,
  pièces (x/y validées, et le nombre de pièces reçues à vérifier), paiement.
- Le tableau de bord affiche trois indicateurs cliquables : dossiers en cours
  (hors clôturés et annulés), paiements à vérifier, dossiers avec pièces reçues à vérifier.

## 3. Traiter un dossier pas à pas

1. **Attribuer un conseiller** (bloc « Conseiller ») si le dossier n'en a pas.
   Le conseiller choisi reçoit un e-mail. Les nouveaux dossiers reçoivent le
   conseiller par défaut (`DCK_CREATION_CONSEILLER`).
2. **Lire la demande** : coordonnées, réponses du formulaire d'origine et
   **informations du client** (les 4 questions : associés, activité, local, nom souhaité).
3. **Publier le devis** : montant, acompte pour démarrer, détail (honoraires,
   frais officiels, notaire). « Enregistrer sans publier » garde un brouillon invisible
   pour le client. « Publier le devis » passe le dossier en **Devis envoyé** et envoie
   l'e-mail au client. Un devis publié peut être corrigé tant qu'aucun paiement n'est validé
   (le client reçoit alors le devis mis à jour, le statut ne recule pas).
4. **Valider le paiement** (voir § 4).
5. **Vérifier les pièces** : pour chaque pièce, « Voir » ou « Télécharger » les fichiers
   déposés, puis :
   - **Valider** ;
   - **À refaire** : commentaire obligatoire, envoyé au client par e-mail ;
   - **Non concernée** : seulement pour les pièces conditionnelles (« si … ») ;
   - **Remettre à « Manquante »** en cas d'erreur ;
   - **Ajouter un fichier** : pièce reçue par e-mail ou apportée au cabinet.
   Les pièces « préparées par le cabinet » se marquent **Prêtes** quand elles sont signées.
   Quand toutes les pièces du client sont validées (ou non concernées) et le paiement validé,
   le dossier passe **automatiquement** en **Pièces complètes** (e-mail « Dossier complet,
   rendez-vous de signature »).
6. **Actes signés** : bouton dans « Démarches » (pas d'e-mail au client).
7. **Déposé au CEPICI** : saisir le **n° de dossier CEPICI** (obligatoire). Le client
   reçoit « Votre dossier est déposé (n° …) ».
8. **Documents finaux** : déposer RCCM, IDU, DFE, statuts (PDF, JPG ou PNG, 10 Mo max).
   - un **RCCM** passe le dossier en **RCCM obtenu** et enregistre la date d'immatriculation
     (point de départ de la relance du casier judiciaire) ;
   - une **DFE** passe le dossier en **DFE obtenue** ;
   - les autres documents envoient « Un document est disponible ».
   Le client les retrouve dans « Mes documents ».
9. **Clôturer** : message de remerciement et proposition d'accompagnement comptable.
   **Annuler** : motif obligatoire, e-mail au client facultatif (case cochée par défaut).

**Règle : aucune démarche avant paiement validé.** Payé, Pièces complètes, Actes signés,
Déposé au CEPICI, RCCM, DFE et Clôturé sont refusés tant qu'aucun paiement (ou acompte)
n'est validé ; le refus s'affiche en message d'erreur et est noté dans le journal.

Chaque opération est inscrite dans l'**historique** du dossier et dans le **journal des activités**.
Les fichiers sont stockés hors du dossier public (disque `local`,
`storage/app/private/dossiers-creation/{id}/…`) et ne sont servis qu'aux administrateurs connectés.

## 4. Validation des paiements

**Wave ou Orange Money** : le client dépose une capture ou un reçu (identifiant de
transaction facultatif) ; le dossier est « Paiement en vérification » et le conseiller est prévenu.

1. Ouvrir la preuve (« Voir ») et relever l'identifiant de transaction.
2. Vérifier la transaction sur le compte Wave ou Orange Money **du cabinet**
   (montant et référence du dossier dans le motif).
3. **Valider** en saisissant le **montant réellement reçu** : le paiement est marqué validé
   (par qui, quand), le dossier passe en **Payé** et le client reçoit l'e-mail qui vaut reçu
   (montant et moyen de paiement).
4. Ou **Refuser** avec un **motif obligatoire** : le dossier revient à **Devis envoyé**
   et le client reçoit le motif (pas de message générique).

**Au cabinet** : bloc « Encaissement au cabinet », saisir le montant encaissé.
Un paiement validé est créé, le dossier passe en **Payé** et le reçu part par e-mail.

Un second paiement (solde) validé après le début des démarches envoie un reçu sans faire reculer le statut.

## 5. Relances automatiques

Commande `php artisan creation:relancer` (option `--simulation` pour voir sans rien envoyer),
planifiée chaque jour à 08:41, heure d'Abidjan (`routes/console.php`, à côté de
`cga:relancer-tickets`). Elle nécessite la tâche cron `* * * * * php artisan schedule:run`.

| Le dossier attend… | Statut | J+2 et J+5 | J+7 |
|---|---|---|---|
| les 4 informations | Nouvelle demande | e-mail de relance au client | alerte e-mail au conseiller |
| le paiement | Devis envoyé | idem | idem |
| des pièces (manquantes ou à refaire) | Payé | idem, avec la liste des pièces | idem |

- Les jours se comptent depuis le **dernier changement de statut** ; chaque changement remet
  le compteur à zéro (`nb_relances`, `derniere_relance_le`, `alerte_conseiller_le`).
- L'alerte au conseiller (ou à l'équipe `dck.notify_recipients` sans conseiller) part une seule fois.
- Aucune relance quand le dossier attend le cabinet (paiement en vérification, pièces reçues
  non encore vérifiées…).
- **Casier judiciaire** : si la pièce « casier » n'est pas validée, une relance part
  **60 jours après l'immatriculation** (date du RCCM), une seule fois (`relance_casier_le`),
  avant l'échéance des 75 jours.
- La commande est idempotente : la relancer le même jour n'envoie rien de plus ; après une
  interruption, elle rattrape avec une seule relance.

## 6. Variables d'environnement

| Variable | Rôle |
|---|---|
| `DCK_CREATION_CONSEILLER` | E-mail d'un compte administrateur attribué par défaut aux nouveaux dossiers. Vide : dossier sans conseiller, l'équipe (`DCK_NOTIFY_RECIPIENTS`) est prévenue. |
| `DCK_PAIEMENT_WAVE_NUMERO` | Numéro Wave du cabinet affiché au client. Vide : le client est invité à le demander à son conseiller. |
| `DCK_PAIEMENT_WAVE_TITULAIRE` | Nom du titulaire du compte Wave (défaut : DC-KNOWING). |
| `DCK_PAIEMENT_ORANGE_NUMERO` | Numéro Orange Money du cabinet. |
| `DCK_PAIEMENT_ORANGE_TITULAIRE` | Nom du titulaire du compte Orange Money (défaut : DC-KNOWING). |

Après modification du `.env` en production : `php artisan config:cache`.
