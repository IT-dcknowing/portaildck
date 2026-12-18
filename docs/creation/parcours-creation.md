# Parcours « Création d'entreprise » sur portaildck.dc-knowing.com

> **Abandonné pour la première version (18/12/2026).** Le cabinet a choisi un suivi entièrement par e-mail,
> sans espace client, sans paiement ni devis en ligne : voir `docs/creation/automatisation-formalisation.md`.
> Les listes de pièces du §3 restent la source de `config/creation.php`.

**Spécification à transmettre aux développeurs, DC-KNOWING, 17/12/2026**

Ce document est à donner tel quel à l'assistant IA du développeur.

Le but : dès que le client a soumis sa demande, il voit **la liste exacte des pièces à apporter** selon la forme juridique choisie, **les moyens de payer** (au cabinet, par Wave ou par Orange Money) et **un espace où suivre son dossier**. Le conseiller du cabinet reste visible à chaque étape : le client doit sentir qu'un humain suit son dossier.

---

## 1. Ce qui se passe juste après la soumission

**À l'écran, sur la page de confirmation**, et **dans un e-mail envoyé automatiquement**, le client voit :
1. la référence de son dossier (ex. DEV-1797220851195) ;
2. le nom et le WhatsApp de son conseiller ;
3. **la liste des pièces à fournir, générée selon la forme juridique choisie** (voir § 3) ;
4. les 3 façons de remettre ses pièces : déposer les fichiers dans son espace de suivi, les envoyer par e-mail en indiquant la référence, ou les apporter au cabinet ;
5. **les moyens de paiement** (voir § 4) ;
6. un bouton **« Suivre mon dossier »**.

**4 questions à poser dans l'espace de suivi**, pour compléter la demande :
1. Combien d'associés ? (s'il n'y en a qu'un, on propose SARLU ou SASU)
2. Quelle est l'activité exacte de l'entreprise ?
3. Le local : bail, titre de propriété ou domiciliation ?
4. Le nom souhaité, avec 2 variantes de secours.

## 2. L'espace « Suivi de mon dossier »

On le construit à partir de la page « Mes devis » actuelle. Le client y accède avec **sa référence et un code à 6 chiffres reçu par e-mail**, sans mot de passe.

| Bloc | Contenu |
|---|---|
| Avancement | Barre d'étapes avec les statuts du § 5 |
| Mes informations | Les 4 questions du § 1 |
| Mon devis | Montant, bouton « Accepter le devis » |
| Paiement | Les moyens de paiement et l'envoi de la preuve (voir § 4) |
| Mes pièces | La liste générée selon la forme juridique. Pour chaque pièce : dépôt de fichier (PDF, JPG ou PNG, 10 Mo max) et statut **Manquante / Reçue / Validée / À refaire** (avec un commentaire du conseiller) |
| Mon conseiller | Photo, nom, bouton WhatsApp |
| Mes documents | En fin de dossier : RCCM, IDU, DFE et statuts à télécharger |

## 3. Les pièces à fournir par forme juridique

Source : listes officielles du CEPICI (guichet des formalités). Le portail génère la liste selon la forme choisie. Les pièces marquées **[cabinet]** sont préparées par le cabinet ; le client se contente de les signer.

**Pièces communes à toutes les formes (fournies par le client)**
- copie de la CNI ou du passeport du dirigeant et de chaque associé ; extrait de naissance si la filiation ne figure pas sur la pièce ;
- contrat de bail en 2 exemplaires, sans rature, mot barré ni surcharge, ou titre de propriété, ou attestation de domiciliation ;
- plan de localisation du local ;
- extrait de casier judiciaire de moins de 3 mois, **ou** déclaration sur l'honneur [cabinet], puis le casier dans les 75 jours suivant l'immatriculation ;
- procuration légalisée et pièce d'identité du mandataire, si quelqu'un d'autre dépose ou retire le dossier ;
- si un associé est une société : ses statuts, son extrait RCCM et la pièce d'identité de son représentant.

**En plus, selon la forme :**

| Forme | Pièces en plus | Notaire |
|---|---|---|
| **Entreprise individuelle** | Certificat de résidence de moins de 6 mois ; extrait d'acte de mariage si le dirigeant est marié ; formulaire unique « Personne physique » [cabinet] | Non |
| **SARL / SARLU** | Statuts : 4 originaux + 1 par associé [cabinet] ; DSV en 2 exemplaires [cabinet] ; liste certifiée des dirigeants [cabinet] ; formulaire unique « Personne morale » [cabinet] ; PV de dépôt en 3 exemplaires [cabinet] | Facultatif |
| **SAS / SASU** | Statuts : 4 originaux [cabinet] ; **DNSV notariée** en 2 exemplaires ; liste certifiée des dirigeants et du président [cabinet] ; formulaire unique « Personne morale » [cabinet] ; PV de dépôt en 3 exemplaires [cabinet] | **Obligatoire** |
| **SA** | Statuts et PV d'assemblée : 5 exemplaires [cabinet] ; **DNSV notariée** ; liste certifiée des dirigeants et administrateurs [cabinet] ; désignation d'un commissaire aux comptes | **Obligatoire** |

**Frais officiels à afficher dans le devis** (en plus des honoraires du cabinet) : RCCM 10 000 F ; certificat de dépôt 5 000 F ; enregistrement du bail 2,5 % du loyer total sur la durée du bail, plus 500 F de timbre par page ; enregistrement du PV 18 000 F (SAS) ; au-delà de 10 millions de capital, 0,3 % du capital (minimum 18 000 F) ; notaire en plus pour la SAS et la SA. La publication, la CNPS et l'IDU sont gratuites.

## 4. Paiement : au cabinet, Wave ou Orange Money

| Moyen | Ce que voit le client | Ce que fait le portail |
|---|---|---|
| **Au cabinet** | Adresse, horaires, bouton « Prendre rendez-vous » | Statut « Paiement prévu au cabinet ». Le conseiller passe le dossier en « Payé » quand il encaisse, et un reçu part automatiquement |
| **Wave** | Numéro Wave du cabinet, montant, consigne « Indiquez la référence DEV-… dans le motif » | Le client dépose la **capture ou le reçu**, ou l'envoie par e-mail ou WhatsApp. Statut « Paiement en vérification » |
| **Orange Money** | Numéro Orange Money du cabinet, montant, même consigne | Identique à Wave |

**Validation des paiements Wave et Orange Money :**
1. Le client dépose la preuve, avec un champ facultatif pour l'identifiant de transaction.
2. Le conseiller reçoit une notification et vérifie le paiement sur le compte Wave ou Orange Money du cabinet.
3. Il clique sur **« Valider »** (le dossier passe en « Payé », un e-mail et un reçu partent) ou sur **« Refuser »** (motif obligatoire, le client est prévenu).
4. **Règle : aucune démarche ne commence tant que le paiement (ou l'acompte) n'est pas validé.**

## 5. Statuts et messages automatiques

| Statut | Déclencheur | Message envoyé au client |
|---|---|---|
| Nouvelle demande | Soumission | E-mail avec pièces, paiement et lien de suivi (§ 1) |
| Informations complétées | Le client répond aux 4 questions | « Merci, votre devis arrive » |
| Devis envoyé | Le conseiller publie le devis | Devis et bouton « Accepter » |
| Paiement en vérification | Le client dépose sa preuve | « Paiement reçu, en cours de vérification » |
| Payé | Le conseiller valide | Reçu et prochaines étapes |
| Pièces complètes | Toutes les pièces sont « Validées » | « Dossier complet, rendez-vous de signature » |
| Actes signés | Le conseiller | — |
| Déposé au CEPICI | Le conseiller saisit le n° de dossier CEPICI | « Votre dossier est déposé (n° …) » |
| RCCM obtenu, puis DFE obtenue | Le conseiller dépose le document | Document disponible dans « Mes documents » |
| Clôturé | Le conseiller | Remerciement et proposition d'accompagnement comptable |

**Relances automatiques** : si les informations, les pièces ou le paiement manquent, relances à J+2 et à J+5, puis alerte au conseiller à J+7. Pour la déclaration sur l'honneur, relance pour le casier judiciaire à J+60 après l'immatriculation, avant l'échéance des 75 jours.

## 6. Côté cabinet (back-office)

- Une liste des dossiers, filtrable par statut et par conseiller.
- Sur chaque dossier : historique, pièces (valider ou demander à refaire), validation des paiements, champ « n° de dossier CEPICI », dépôt des documents finaux.
- Notification (e-mail ou WhatsApp) au conseiller à chaque nouvelle demande, preuve de paiement ou pièce déposée.

---

## Points à trancher par le cabinet avant le développement

1. Tarif des honoraires par forme juridique (la carte de l'offre affiche 150 000 à 500 000 F, la notification « sur devis », la grille interne 450 000 F).
2. Frais officiels et notaire : inclus dans le prix ou facturés en plus ?
3. Montant de l'acompte pour démarrer.
4. Numéros Wave et Orange Money du cabinet à afficher.
5. Conseiller attribué par défaut aux nouvelles demandes.

*Contact : Alex KOFFI, Transformation Digitale, DC-KNOWING*
