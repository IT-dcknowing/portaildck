# Parcours création : côté client

Mise en œuvre des §1 à §5 de `docs/creation/parcours-creation.md` (17/12/2026), côté visiteur.
Le socle (config, modèles, `App\Services\CreationDossiers`, e-mails) est décrit dans ce même dossier ;
le back-office des dossiers est livré à part.

## Entrées du parcours

| Entrée | Ce qui se passe |
|---|---|
| Formulaire `/creation` | Formes de `config('creation.formes')` (EI, SARL, SARLU, SAS, SASU, SA, autre). EI : ni capital, ni associés, ni durée. SARLU / SASU / EI : un seul associé. La chaîne `FormSubmission` reste inchangée (e-mail équipe, `Entreprise`, `Demande`, accusé de réception), puis `CreationDossiers::creer()` ouvre le dossier (`demande_id`, `formulaire` = réponses) et le visiteur est redirigé vers `/creation/confirmation`. Si l'ouverture du dossier échoue, il garde l'ancien message de succès et l'erreur part dans le journal (`creation.dossier`, catégorie technique). |
| Devis « Mes devis » (accueil) et `/nos-offres` | `QuoteController` : quand l'offre est l'Assistance à la formalisation (`offre_id = presta-formalisation`, ou libellé contenant « formalisation » / « création d'entreprise »), un dossier est ouvert (`source = devis`, `devis_reference` = id `DEV-…`, forme du champ `forme` sinon `autre`). La réponse JSON ajoute `dossier: {reference, suivi_url}` ; la carte du devis affiche alors « Suivre mon dossier ». Les autres devis ne changent pas. |

Dans les deux cas, la session du navigateur qui vient d'envoyer la demande est ouverte sur le dossier :
le bouton « Suivre mon dossier » mène directement à l'espace, sans code. Ailleurs (autre appareil,
session expirée), il faut la référence et le code reçu par e-mail.

## Page de confirmation (`/creation/confirmation`)

Accessible 30 minutes après la soumission, dans la même session (clé `creation_confirmation`), sinon
renvoi vers `/creation`. Aucune donnée personnelle dans l'URL : Google Tag Manager y est chargé et
l'attribut `data-dck-lead-success="creation"` déclenche `generate_lead` une seule fois (`public/js/analytics.js`).
Contenu : référence, conseiller (nom, WhatsApp) ou coordonnées du cabinet, pièces selon la forme
(pièces « cabinet » : « Préparée par le cabinet, vous la signez. »), 3 façons de remettre les pièces,
moyens de paiement, bouton « Suivre mon dossier ». En-têtes `noindex` et `no-store`.

## Espace « Suivi de mon dossier » (`/creation/suivi?ref=CRE-AAAA-NNNNN`)

- **Connexion** : référence + code à 6 chiffres (`CreationDossiers::verifierCode`, 5 essais puis code
  invalidé, validité de `config('creation.code.validite_minutes')`). « Recevoir un nouveau code » :
  même message que la référence existe ou non ; un envoi au plus toutes les 2 minutes par référence.
- **Session** : clé `creation_suivi` = `{id, ref}`, un seul dossier à la fois, identifiant de session
  régénéré à la connexion et à la déconnexion. Toutes les actions portent sur le dossier de la session
  (jamais sur un identifiant envoyé par le client) ; une pièce ou un document d'un autre dossier : 404.
- **Sans script tiers** : gabarit `creation.layout` avec `sansTiers = true` (ni GTM, ni bandeau, ni
  `analytics.js`), `noindex`, `Cache-Control: private, no-store`.

| Bloc | Fonctionnement |
|---|---|
| Avancement | `CreationEspaceClient::etapes()` : statuts de `config('creation.statuts')` dans l'ordre, « Paiement prévu au cabinet » et « Paiement en vérification » fusionnés en « Paiement », « Annulé » à part. |
| Mes informations | 4 questions, enregistrées dans `dossiers_creation.infos` : `nombre_associes`, `activite`, `local` (`bail` / `propriete` / `domiciliation`), `nom_souhaite`, `nom_variante_1`, `nom_variante_2` (+ `enregistre_le`). Un seul associé : suggestion SARLU / SASU. Statut `nouvelle` → `infos_completees` (e-mail « Merci, votre devis arrive »), conseiller prévenu. |
| Mon devis | « En préparation » tant que `devis_envoye_le` et `devis_montant` ne sont pas remplis. Ensuite : honoraires, acompte, détail, frais officiels (`config('creation.frais_officiels')`), bouton « Accepter le devis » (`devis_accepte_le`, événement `devis`, conseiller prévenu). |
| Paiement | Possible une fois le devis publié, s'il n'y a ni paiement en vérification ni paiement validé. Au cabinet : adresse (pas d'horaires inventés), « Prendre rendez-vous » vers `/#contact`, paiement `prevu` + statut `paiement_prevu_cabinet`. Wave / Orange Money : numéro (ou « numéro communiqué par votre conseiller » si `DCK_PAIEMENT_WAVE_NUMERO` / `DCK_PAIEMENT_ORANGE_NUMERO` sont vides), montant (acompte sinon devis), consigne de motif, dépôt de la preuve + identifiant facultatif → paiement `en_verification` (`preuve_chemin`, `preuve_nom`) + statut `paiement_en_verification` + conseiller prévenu. Paiement refusé : motif affiché, nouveau dépôt possible. |
| Mes pièces | Statut (Manquante, Reçue, Validée, À refaire, Non concernée) et commentaire du conseiller. Dépôt de 1 à 5 fichiers PDF / JPG / PNG, 10 Mo chacun (extension ET vrai type MIME vérifiés) ; la pièce passe « Reçue », `dossier_pieces.fichiers` reçoit `{chemin, nom, taille, mime, depose_le}`, événement `piece`, conseiller prévenu. Pièces « cabinet » et pièces validées : pas de dépôt. |
| Mon conseiller | Photo (`users.photo` : URL absolue ou chemin du disque `public`), sinon initiales ; nom ; bouton WhatsApp. Sans conseiller : « Équipe DC-KNOWING » et le numéro du cabinet. |
| Mes documents | Liste de `dossier_documents` ; téléchargement par `/creation/suivi/documents/{id}`, seulement pour le dossier de la session. |

## Fichiers

Disque `local` (privé, `storage/app/private`), dossier `dossiers-creation/{id}/pieces` et
`dossiers-creation/{id}/paiements`, nom aléatoire ; le nom d'origine est conservé à part.
Aucune URL publique.

## Limitation de fréquence (par adresse IP, compteurs séparés)

Connexion 10/min, nouveau code 5 par 10 min (et 1 par 2 min par référence), actions (infos, devis,
cabinet) 30/min, dépôts (preuve, pièces) 15/min.

## Code

- `app/Services/CreationEspaceClient.php` : session, étapes, infos, devis, paiement, pièces, fichiers, devis formalisation.
- `app/Http/Controllers/CreationSuiviController.php`, `CreationController` (store + confirmation), `QuoteController`.
- Vues : `resources/views/creation/` (`layout`, `confirmation`, `_pieces`, `_paiement-moyens`, `suivi/connexion`, `suivi/espace`, `suivi/_conseiller`, `suivi/_flash`) ; styles `public/css/dk-creation.css` (complète `dk-cga.css`).
- Tests : `tests/Feature/CreationEspaceClientTest.php`.

## Points ouverts

- Le client reçoit deux e-mails après le formulaire : l'accusé de réception générique de `FormSubmission` et l'e-mail du dossier (pièces, paiement, code). À fusionner si le cabinet le souhaite.
- Horaires du cabinet non renseignés : rien n'est affiché.
- Format de `users.photo` à confirmer avec le back-office (supposé : chemin sur le disque `public` ou URL).
