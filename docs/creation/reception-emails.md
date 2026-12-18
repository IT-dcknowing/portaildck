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

Mise en service pas à pas : **`docs/creation/MISE-EN-SERVICE-FORMALISATION.md`**. Ce document-ci
détaille le fonctionnement.

## 1. Adresse de réception

L'adresse figure en **Reply-To** des e-mails envoyés au prospect et **en clair** dans leur texte.
Préréglage : **`dcknowing@gmail.com`** (`DCK_FORMALISATION_REPLY_TO`), la boîte la plus suivie par le
cabinet ; chaque e-mail envoyé au prospect y est aussi copié en copie cachée. Sans relève (réglage par
défaut), les réponses arrivent simplement dans cette boîte. Si la relève est activée, la boîte, qui
reçoit aussi le courrier ordinaire, est traitée en **boîte partagée** (`DCK_INBOUND_BOITE_PARTAGEE=true`) :

- un e-mail sans lien avec une demande de formalisation (pas de fil, pas de référence `CRE-`, expéditeur
  sans dossier ouvert, mot « formalisation » absent) est **laissé tel quel** : ni lu, ni déplacé,
  ni enregistré, ni signalé ;
- seuls les e-mails pris en charge par le portail (rattachés, ou conservés en « non rattachés »)
  sont marqués lus et rangés dans le dossier `Traites`.

Pour une boîte **dédiée** (ex. `formalisation@dc-knowing.com`) : changer `DCK_FORMALISATION_REPLY_TO`
et `DCK_INBOUND_IMAP_USERNAME`, et mettre `DCK_INBOUND_BOITE_PARTAGEE=false` (tout message non
rattaché est alors conservé et signalé).

## 2. Option A : relève IMAP (préréglée, désactivée tant que le mot de passe est vide)

Valeurs préremplies dans `.env.production.example` (et par défaut dans `config/creation.php`) :

```
DCK_INBOUND_IMAP_HOST=imap.gmail.com
DCK_INBOUND_IMAP_PORT=993
DCK_INBOUND_IMAP_ENCRYPTION=ssl
DCK_INBOUND_IMAP_USERNAME=dcknowing@gmail.com
DCK_INBOUND_IMAP_PASSWORD=                    # mot de passe d'application Gmail (jamais dans git)
DCK_INBOUND_IMAP_FOLDER=INBOX
DCK_INBOUND_IMAP_FOLDER_TRAITES=Traites       # créé automatiquement ; vide = rien n'est déplacé
```

La relève s'active quand hôte, identifiant **et** mot de passe sont renseignés. Vérification :
`php artisan formalisation:verifier`.

Fonctionnement (commande `creation:relever-reponses`, toutes les 5 minutes, `withoutOverlapping`) :

- **non destructif** : le portail retient le dernier message examiné (UID IMAP, table `releves_imap`)
  et ne lit que les messages arrivés depuis, **sans les marquer comme lus** (lecture « peek ») ; qu'un
  membre de l'équipe ait déjà lu un message dans son webmail ne change rien ;
- la **première relève** part de maintenant : l'historique de la boîte n'est jamais repris ;
- 30 messages au plus par passage (les suivants au passage d'après) ;
- message pris en charge : marqué lu et rangé dans `Traites` ; courrier ordinaire : intact ;
- message illisible : laissé dans la boîte (journal technique) ; erreur passagère (base indisponible) :
  nouvel essai au passage suivant, abandon après 3 échecs sur le même message ;
- un message déjà traité n'est jamais rattaché deux fois (Message-ID conservé en base).

Bibliothèque : `webklex/php-imap` (pur PHP, n'exige pas l'extension PHP `imap`). Si le certificat du
serveur ne correspond pas au nom d'hôte, utiliser le nom indiqué par LWS ;
`DCK_INBOUND_IMAP_VALIDATE_CERT=false` est un dernier recours.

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
ou dans le portail) pour le ramener à celui-ci. L'option A suffit dans la plupart des cas.

## 4. Comment une réponse est rattachée

Dans l'ordre :

1. **Fil de l'e-mail** : `In-Reply-To` / `References` contiennent le Message-ID d'un e-mail envoyé par le
   portail (enregistré à l'envoi) ou d'une réponse déjà rattachée ;
2. **Référence** `CRE-AAAA-NNNNN` dans l'objet, puis dans le corps ;
3. **Adresse de l'expéditeur** égale à celle d'**un seul** dossier ouvert (ni clos ni annulé).

Sinon, s'il parle d'une demande de formalisation (ou si la boîte est dédiée), l'e-mail est conservé dans **E-mails non rattachés** (avec ses pièces jointes, dans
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
