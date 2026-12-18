# Réception des réponses des prospects par e-mail

Le prospect répond à l'e-mail de confirmation (ou à une demande de pièces manquantes) **depuis sa
messagerie**, avec ses documents en pièces jointes. Le portail doit lire ces réponses pour les rattacher
au bon dossier. Deux entrées, au choix, alimentent **le même traitement**
(`App\Services\ReponsesEntrantes`) :

| | A. Relève IMAP (recommandée chez LWS) | B. Webhook HTTP |
|---|---|---|
| Principe | Le portail lit la boîte de réception toutes les 5 minutes | Un fournisseur (Brevo, Mailgun, Postmark…) pousse chaque e-mail reçu vers le portail |
| À fournir | Identifiants IMAP d'une boîte LWS | Un compte chez le fournisseur et un enregistrement MX dédié |
| Délai | 5 minutes au plus | Immédiat |
| Infrastructure | Aucune en plus (cron déjà en place) | Un service externe |

Sans réglage, **rien n'est relevé** : les réponses arrivent seulement dans la boîte du cabinet, comme
un e-mail ordinaire. Tout le reste (confirmation à 5 minutes, administration) fonctionne déjà.

## 1. Choisir l'adresse de réception

L'adresse figure en **Reply-To** des e-mails envoyés au prospect et **en clair** dans leur texte.

- Recommandé : une **boîte dédiée**, par exemple `formalisation@dc-knowing.com`, créée dans le panneau
  LWS. Le portail ne traite que ce qu'elle reçoit ; rien d'autre ne s'y mélange.
- Possible : `infos@dc-knowing.com` (valeur par défaut). Mais alors **tous** les e-mails reçus sur cette
  adresse passent par le traitement : ceux sans référence finissent en « E-mails non rattachés »
  (l'équipe est prévenue à chaque fois). À éviter si la boîte reçoit beaucoup d'autres messages.

```
DCK_FORMALISATION_REPLY_TO=formalisation@dc-knowing.com
```

## 2. Option A : relève IMAP de la boîte LWS

Renseigner dans `.env` (valeurs du panneau LWS, rubrique « Messagerie », « Configuration des clients ») :

```
DCK_INBOUND_IMAP_HOST=mail.dc-knowing.com     # serveur IMAP LWS indiqué dans le panneau
DCK_INBOUND_IMAP_PORT=993
DCK_INBOUND_IMAP_ENCRYPTION=ssl
DCK_INBOUND_IMAP_USERNAME=formalisation@dc-knowing.com
DCK_INBOUND_IMAP_PASSWORD=…                   # mot de passe de la boîte, jamais dans git
DCK_INBOUND_IMAP_FOLDER=INBOX
DCK_INBOUND_IMAP_FOLDER_TRAITES=Traites       # créé au premier passage ; vide = messages seulement marqués lus
```

Puis `php artisan config:cache` et un essai : `php artisan creation:relever-reponses`.

Fonctionnement (commande `creation:relever-reponses`, toutes les 5 minutes, `withoutOverlapping`) :

- seuls les messages **non lus** du dossier `INBOX` sont lus (30 au plus par passage) ;
- chaque message traité (rattaché, non rattaché, doublon ou ignoré) est **marqué lu et rangé** dans
  `Traites` : la boîte de réception reste propre, et l'on retrouve tout dans `Traites` ;
- un message illisible ou en erreur est **marqué lu mais laissé dans `INBOX`** (journal technique) :
  à regarder à la main dans le webmail ;
- un message déjà traité n'est jamais rattaché deux fois (Message-ID conservé en base).

Bibliothèque : `webklex/php-imap` (pur PHP, n'exige pas l'extension PHP `imap`, absente sur beaucoup
d'hébergements). Si le certificat du serveur ne correspond pas au nom d'hôte, utiliser le nom indiqué
par LWS ; `DCK_INBOUND_IMAP_VALIDATE_CERT=false` est un dernier recours.

Attention : ne lisez pas la boîte dédiée depuis un logiciel de messagerie qui marque les messages
comme lus **avant** le passage du portail (le portail ne lit que les non lus). Consultez plutôt le
dossier `Traites`, ou l'administration du portail.

## 3. Option B : webhook d'un fournisseur

Point d'entrée : `POST https://portaildck.dc-knowing.com/webhooks/email-entrant`.

- **Désactivé (404)** tant que `DCK_INBOUND_WEBHOOK_SECRET` est vide. Choisir une valeur longue et
  aléatoire (`openssl rand -hex 32`).
- Le secret est envoyé dans l'en-tête `X-Webhook-Secret` (de préférence) ou dans le paramètre
  `secret` (URL ou corps) quand le fournisseur ne permet pas d'en-tête. Mauvais secret : 401, journalisé.
- Sans session, cookie ni jeton CSRF ; limité à 60 appels par minute.

Format accepté (JSON ou `multipart/form-data`) :

| Champ | Contenu |
|---|---|
| `from` | `Nom <adresse>` ou adresse seule (**obligatoire**) |
| `to`, `subject`, `date` | facultatifs |
| `text`, `html` | corps du message (le texte est préféré ; le HTML est converti en texte) |
| `message_id`, `in_reply_to`, `references` | en-têtes d'origine, avec ou sans chevrons |
| `headers` | objet `{ "Auto-Submitted": "auto-replied", … }` (facultatif, sert à écarter les réponses automatiques) |
| `attachments` | JSON : `[{ "filename": "cni.pdf", "content_type": "application/pdf", "content": "<base64>" }]` ; multipart : fichiers `attachments[]` |

Réponse : `{"statut": "rattache", "reference": "CRE-2026-00001"}`, ou `non_rattache`, `doublon`,
`ignore` (avec `raison`). Un fournisseur qui rejoue le même appel obtient `doublon` : rien n'est créé
deux fois.

Brevo (« Inbound parsing »), Mailgun (« Routes »), Postmark (« Inbound ») et SendGrid (« Inbound Parse »)
envoient chacun leur propre format : il faut un petit adaptateur (quelques lignes, chez le fournisseur
ou dans le portail) pour le ramener à celui-ci. Ce choix est à faire avec le cabinet ; l'option A suffit
dans la plupart des cas.

## 4. Comment une réponse est rattachée

Dans l'ordre :

1. **Fil de l'e-mail** : `In-Reply-To` / `References` contiennent le Message-ID d'un e-mail envoyé par le
   portail (enregistré à l'envoi) ou d'une réponse déjà rattachée ;
2. **Référence** `CRE-AAAA-NNNNN` dans l'objet, puis dans le corps ;
3. **Adresse de l'expéditeur** égale à celle d'**un seul** dossier ouvert (ni clos ni annulé).

Sinon l'e-mail est conservé dans **E-mails non rattachés** (avec ses pièces jointes, dans
`storage/app/private/emails-entrants/non-rattaches/`), l'équipe est prévenue, et un conseiller le
rattache ou l'écarte depuis l'administration (`docs/creation/back-office.md` §4).

Sont **ignorés** (journal technique seulement) : les réponses automatiques (`Auto-Submitted`,
`X-Autoreply`, `Precedence: bulk`, objets « Réponse automatique », « Absence », « Out of office »…) et
les messages venant d'une adresse du cabinet (`MAIL_FROM_ADDRESS`, adresse de réception, identifiant
IMAP, `DCK_INBOUND_ADRESSES_CABINET`), pour éviter les boucles. Les **avis de non-remise**
(`MAILER-DAEMON`, « Undelivered Mail… ») vont en « non rattachés » : ils signalent une adresse erronée.

## 5. Pièces jointes

- Types acceptés : `pdf, jpg, jpeg, png, doc, docx, xls, xlsx, odt` ; 10 Mo maximum par fichier
  (`DCK_INBOUND_PJ_MAX_KO`) ; 20 au plus par message.
- Les autres sont écartées et signalées (fiche du dossier et notification). Les petites images intégrées
  au corps du message (logos de signature, moins de 15 Ko) sont écartées sans être signalées.
- Stockage privé (`storage/app/private/dossiers-creation/<référence>/reponses/<n°>/`), téléchargement
  uniquement depuis l'administration (journalisé). À inclure dans les sauvegardes.

## 6. Sécurité

- Mot de passe IMAP et secret du webhook : **uniquement dans `.env`**, jamais dans git.
- Aucune pièce jointe n'est servie publiquement ; aucun contenu d'e-mail n'est écrit dans le journal
  (seulement des références et des compteurs).
- Le webhook compare le secret en temps constant et refuse tout appel sans secret valide.

## 7. Tâche cron obligatoire

L'envoi à 5 minutes, la relève IMAP et l'alerte « sans réponse » passent par le planificateur Laravel.
La tâche déjà exigée pour l'adhésion CGA suffit :

```
* * * * * cd /chemin/vers/portaildck && php artisan schedule:run >> /dev/null 2>&1
```

Aucune file d'attente (`queue:work`) n'est nécessaire.
