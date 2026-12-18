# Demandes de formalisation : suivi dans l'administration

Guide pour les conseillers du cabinet. Cahier des charges : `docs/creation/automatisation-formalisation.md`
(18/12/2026). Mise en service (développeur) : `docs/creation/MISE-EN-SERVICE-FORMALISATION.md` ;
détails de la réception : `docs/creation/reception-emails.md`.

Menu **Création d'entreprise** dans `/admin` (route `admin.creations.index`).

## 1. Ce qui se passe sans vous

1. Le prospect remplit le formulaire habituel (`/creation`, ou un devis « Assistance à la formalisation »
   depuis « Mes devis » ou « Nos offres »). Le cabinet reçoit sa **notification habituelle** ; le visiteur
   voit le **même message de succès** qu'avant. Un dossier `CRE-AAAA-NNNNN` est ouvert en silence,
   statut **Nouvelle demande reçue**. Le prospect ne reçoit pas d'accusé de réception immédiat.
2. **5 minutes après** (réglage `DCK_FORMALISATION_DELAI_MINUTES`), la tâche planifiée envoie au prospect
   l'**e-mail de confirmation** : remerciement, ce que le formulaire nous a déjà appris, **documents à
   fournir selon la forme juridique**, **questions complémentaires** (seulement celles dont la réponse
   n'est pas déjà connue) et la consigne « répondez directement à cet e-mail ». Objet :
   « Nous avons bien reçu votre demande de formalisation – DC-KNOWING [CRE-AAAA-NNNNN] ».
   **Aucun prix, aucun devis.** Statuts : **Email de confirmation envoyé**, puis **En attente de réponse du prospect**.
3. Le prospect **répond par e-mail** avec ses documents. La réponse est rattachée au dossier
   (fil de l'e-mail, référence dans l'objet ou adresse de l'expéditeur), ses pièces jointes sont rangées
   dans le stockage privé, et le dossier passe en **Documents reçus** (avec pièces jointes) ou
   **Réponse reçue** (sans). Le conseiller du dossier, ou l'équipe (`DCK_NOTIFY_RECIPIENTS`)
   s'il n'y en a pas, reçoit une notification. Plusieurs réponses vont au même dossier.
4. Sans réponse après **5 jours** (`DCK_FORMALISATION_ALERTE_JOURS`), le cabinet est prévenu une fois.
   Le prospect n'est **jamais relancé automatiquement**.

Seule l'assistance à la formalisation est concernée : les autres prestations gardent leur fonctionnement
(accusé de réception immédiat, pas de dossier). Pour étendre le suivi à une autre prestation, ajouter une
entrée dans `config/creation.php` (`prestations`) et son contenu d'e-mail.

## 2. La liste

- Compteurs par statut (cliquables), filtres : statut, conseiller (dont **Sans conseiller**), recherche
  (référence, nom, e-mail, dénomination) et affichage : **Réponses non lues**, **Réponses à examiner**
  (Réponse reçue + Documents reçus), **Échecs d'envoi**, **Dossiers en cours**.
- Une ligne marquée d'un trait jaune et d'un badge « n non lue(s) » contient une réponse que personne
  n'a encore ouverte. Ouvrir la fiche la marque comme lue.
- Colonne « E-mail de confirmation » : prévu à HH:MM, envoyé, nouvel essai prévu, ou échec (envoi arrêté).
- Bouton **E-mails non rattachés** (avec leur nombre à traiter).

Le **tableau de bord** affiche quatre indicateurs cliquables : dossiers en attente de réponse,
réponses reçues à examiner, e-mails non rattachés, échecs d'envoi de la confirmation.

## 3. La fiche d'un dossier

| Bloc | Contenu et actions |
|---|---|
| Avancement | Les 8 étapes du cahier ; l'étape courante est en jaune |
| E-mails échangés | Tous les e-mails, dans l'ordre : confirmation, demandes de pièces, réponses du prospect (texte sans la citation de l'ancien message, « Afficher le message complet », pièces jointes **Voir** / **Télécharger**, pièces écartées et pourquoi) |
| Demander des pièces manquantes | Cochez les documents manquants, ajoutez un élément libre et un message : le prospect reçoit un e-mail (même adresse de réponse, référence dans l'objet, dans le fil de la conversation). Le dossier repasse en **En attente de réponse du prospect** |
| Documents attendus | La liste de la forme, en aide-mémoire : cochez ce que vous avez reçu (facultatif) |
| Suivi | Statut actuel ; passage manuel en **Dossier à examiner**, **Offre à préparer**, **Offre envoyée**, **Clos** ou **Annulé**, avec une note pour l'historique |
| Email de confirmation | Date prévue ou d'envoi, Message-ID, adresse de réponse, échecs et dernière erreur ; **Envoyer maintenant** / **Renvoyer la confirmation** |
| Prospect | Coordonnées (e-mail, téléphone, WhatsApp), origine (formulaire ou devis), lien vers la demande dans « Demandes » |
| Conseiller | Attribution ; le conseiller reçoit les notifications du dossier |
| Demande initiale | Toutes les réponses du formulaire, avec leurs libellés |
| Historique | Chaque étape, e-mail, réponse et action, avec son auteur |

Règles :

- Les statuts **Nouvelle demande reçue → Documents reçus** évoluent seuls. Dès que vous posez
  **Dossier à examiner**, **Offre à préparer** ou **Offre envoyée**, une nouvelle réponse du prospect
  ne change plus le statut (elle apparaît en « non lue » et vous êtes prévenu).
- L'offre financière est préparée et envoyée **par vous** (hors du portail) : rien n'est chiffré ni
  envoyé automatiquement. Passez ensuite le dossier en **Offre envoyée**.
- Pièces jointes acceptées : PDF, JPG, PNG, Word (doc, docx), Excel (xls, xlsx), ODT, 10 Mo maximum
  par fichier (`DCK_INBOUND_PJ_MAX_KO`). Les autres sont écartées et signalées dans la fiche et dans
  la notification : demandez-les au prospect dans un format accepté.
- Les fichiers sont dans `storage/app/private/dossiers-creation/<référence>/reponses/` (jamais dans
  `public/`) : à inclure dans les sauvegardes. Ils ne s'ouvrent que depuis l'administration.

## 4. E-mails non rattachés

Page **E-mails non rattachés** (`/admin/creations/emails-non-rattaches`) : e-mails reçus à l'adresse de
réception qui parlent d'une demande de formalisation (référence `CRE-` inconnue, mot « formalisation »,
avis de non-remise d'un e-mail du portail, adresse liée à plusieurs dossiers ouverts) mais qu'aucun
dossier ne permet de rattacher. L'équipe est prévenue à chaque fois. Le courrier ordinaire de la boîte
infos@ (sans lien avec une demande) n'apparaît pas ici : il reste dans la boîte, intact, pour l'équipe.

- **Rattacher à ce dossier** : saisissez la référence `CRE-…` (le lien « la liste des demandes »
  cherche les dossiers de l'expéditeur). L'e-mail et ses pièces jointes rejoignent le fil du dossier,
  le statut évolue comme pour une réponse rattachée automatiquement.
- **Écarter** : e-mail sans rapport (publicité, question générale…). Il reste visible dans **Tous**.
- Un **avis de non-remise** signale souvent une adresse de prospect erronée : appelez-le pour la corriger.

## 5. Échecs d'envoi

Si l'e-mail de confirmation ne part pas (serveur de messagerie indisponible, adresse refusée), la tâche
réessaie après 5, 10, 15… minutes, **5 fois au maximum**. Au-delà, l'envoi automatique s'arrête, le
cabinet est prévenu par e-mail et le dossier apparaît dans **Échecs d'envoi** : vérifiez l'adresse,
puis **Envoyer maintenant** depuis la fiche. Un même dossier ne reçoit jamais deux fois la confirmation
automatique, même si la tâche tourne deux fois en même temps (verrou en base).

## 6. « Mon profil »

Menu **Mon profil** (`/admin/profil`) : nom, **WhatsApp** (format `+225 07 …`) et photo. Le nom et le
WhatsApp du conseiller attribué figurent en signature des e-mails envoyés au prospect.
La photo est recadrée en carré (480 × 480), convertie en WebP et enregistrée dans
`public/medias/conseillers/` (à sauvegarder avec les autres médias).

## 7. Journal

Chaque action est tracée dans le journal (`/admin/journal`), sans donnée personnelle : changement de
statut, conseiller, pièces manquantes demandées, pièce jointe consultée, confirmation renvoyée, e-mail
rattaché ou écarté ; et côté système : envois des confirmations, échecs, relèves IMAP, e-mails ignorés
(réponses automatiques, boucles) ou non rattachés.

## 8. Commandes

| Commande | Planification (`routes/console.php`) | Rôle |
|---|---|---|
| `creation:envoyer-confirmations` | chaque minute | Envoie les confirmations arrivées à échéance |
| `creation:relever-reponses` | toutes les 5 minutes | Relève IMAP de la boîte de réception (inactive sans `DCK_INBOUND_IMAP_PASSWORD`) |
| `creation:alerter-sans-reponse` | chaque jour à 8 h 41 (Abidjan) | Prévient le cabinet des prospects sans réponse depuis 5 jours |

| `formalisation:verifier [--email=…]` | à la main | Diagnostic : réglages, tables, SMTP (envoi de test), IMAP, cron |

Toutes reposent sur la tâche cron `schedule:run` (voir `docs/DEPLOIEMENT.md`). Aucune file d'attente
ni aucun worker n'est nécessaire.
