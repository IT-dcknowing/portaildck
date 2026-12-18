# Mise en service : suivi par e-mail des demandes de formalisation

Ce fichier s'adresse au développeur qui déploie le portail. **Tout est préconfiguré** : si le SMTP
du site fonctionne et que le cron `schedule:run` tourne, **il n'y a rien d'autre à faire**.
La relève automatique des réponses (IMAP) est une option, désactivée par défaut.

## En bref : ce que fait la fonctionnalité

1. Un prospect demande l'« Assistance à la formalisation » (formulaire `/creation`, ou devis depuis
   « Mes devis » / « Nos offres »). Rien ne change pour lui à l'écran ; le cabinet reçoit sa
   notification habituelle (`DCK_NOTIFY_RECIPIENTS`). Un dossier `CRE-AAAA-NNNNN` est créé.
2. **5 minutes plus tard**, la tâche planifiée lui envoie un e-mail : documents à fournir selon la forme
   juridique et questions complémentaires. Aucun prix, aucun devis. Reply-To : `dcknowing@gmail.com` (la boîte la plus suivie par le cabinet).
   Une **copie cachée** de cet e-mail part à `dcknowing@gmail.com` : le
   cabinet voit passer tout ce qui est envoyé au prospect (`DCK_FORMALISATION_COPIE_CABINET=true`).
3. Le prospect **répond par e-mail** à `dcknowing@gmail.com` avec ses pièces jointes, en indiquant
   pour chaque document « joint », « plus tard » ou « je ne l'ai pas » (un modèle de réponse est fourni).
   La réponse arrive dans la boîte Gmail du cabinet.
4. **Option** : si un mot de passe d'application Gmail est renseigné, le portail relève aussi la boîte toutes
   les 5 minutes, rattache la réponse au dossier et range les pièces jointes dans `/admin/creations`.
   Sans cette option, le cabinet traite les réponses depuis sa messagerie et met à jour le statut du
   dossier à la main dans `/admin/creations` (guide : `docs/creation/back-office.md`).

Aucune file d'attente, aucun worker, aucune nouvelle dépendance système : le cron `schedule:run`
(déjà exigé pour l'adhésion CGA) suffit.

## Checklist minimale

| # | À faire | Où |
|---|---|---|
| 1 | SMTP configuré comme pour le reste du site (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS=infos@dc-knowing.com`) | `.env` |
| 2 | `php artisan migrate --force` (tables `dossiers_creation`, `dossier_messages`, `emails_non_rattaches`, `dossier_evenements`, `releves_imap`) puis `php artisan config:cache` | serveur |
| 3 | Cron présent : `* * * * * cd /chemin/vers/portaildck && php artisan schedule:run >> /dev/null 2>&1` | panneau LWS |
| 4 | **`php artisan formalisation:verifier --email=votre@adresse`** : l'envoi et le cron doivent être `OK` (la relève IMAP apparaît « désactivée », c'est normal) | serveur |
| (option) | Relève automatique de dcknowing@gmail.com : activer IMAP dans Gmail (Paramètres, Transfert et POP/IMAP), créer un **mot de passe d'application** (compte Google, Sécurité, validation en deux étapes requise) et le mettre dans `DCK_INBOUND_IMAP_PASSWORD=` | `.env` |

Le reste est déjà réglé dans `.env.production.example` et `config/creation.php` :

| Variable | Préréglage | Rôle |
|---|---|---|
| `DCK_FORMALISATION_REPLY_TO` | `dcknowing@gmail.com` | adresse où le prospect répond (affichée dans l'e-mail) |
| `DCK_INBOUND_IMAP_HOST` | `imap.gmail.com` | serveur IMAP (option) |
| `DCK_INBOUND_IMAP_PORT` / `_ENCRYPTION` | `993` / `ssl` | |
| `DCK_INBOUND_IMAP_USERNAME` | `dcknowing@gmail.com` | doit être la même boîte que le Reply-To |
| `DCK_FORMALISATION_COPIE_CABINET` | `true` | copie cachée de chaque e-mail envoyé au prospect à l'adresse de réception |
| `DCK_INBOUND_IMAP_PASSWORD` | vide (option) | la relève reste inactive tant qu'il est vide |
| `DCK_INBOUND_IMAP_FOLDER` | `INBOX` | dossier relevé |
| `DCK_INBOUND_IMAP_FOLDER_TRAITES` | `Traites` | les réponses prises en charge y sont rangées ; **créé automatiquement** |
| `DCK_INBOUND_BOITE_PARTAGEE` | `true` | la boîte Gmail reçoit aussi le courrier ordinaire, qui n'est **jamais touché** |
| `DCK_NOTIFY_RECIPIENTS` | inchangé (infos@, dcknowing@gmail.com, adresses pro…) | reçoivent les notifications de réponse, d'échec, d'e-mail non rattaché |
| `DCK_CREATION_CONSEILLER` | vide | facultatif : e-mail d'un compte admin à qui attribuer les dossiers (il reçoit alors les notifications à la place de l'équipe) |
| `DCK_INBOUND_WEBHOOK_SECRET` | vide | facultatif, voir « Variante webhook » |
| `DCK_FORMALISATION_DELAI_MINUTES` / `_ALERTE_JOURS` | `5` / `5` | délai avant la confirmation ; alerte au cabinet sans réponse du prospect |

## Si la relève est activée : la boîte de réponse est partagée, ce qui est garanti

- La relève **ne marque rien comme lu** et ne déplace que les e-mails qu'elle prend en charge
  (réponses rattachées à un dossier, ou e-mails mentionnant une demande de formalisation qu'elle n'a
  pas su rattacher). Le courrier ordinaire reste dans `INBOX`, intact.
- Elle suit le dernier message examiné (UID IMAP, table `releves_imap`) : qu'un membre de l'équipe lise
  un message avant elle ne pose aucun problème. **La première relève part de maintenant**,
  l'historique de la boîte n'est jamais importé.
- Les e-mails envoyés par le portail lui-même (notifications, copies cachées) sont reconnus et ignorés
  (expéditeur = `MAIL_FROM_ADDRESS` ou l'adresse de la boîte).
- À savoir : un e-mail envoyé à la boîte de réponse par un prospect **qui a un dossier ouvert** est rattaché à ce dossier
  (règle « même expéditeur »), même s'il parle d'autre chose. Il reste consultable dans le dossier `Traites`.

## Variantes

### La boîte de réception est ailleurs

Changer **les deux** adresses (Reply-To et identifiant IMAP doivent désigner la même boîte) :

- **Autre boîte LWS dédiée** (ex. `formalisation@dc-knowing.com`) :
  `DCK_FORMALISATION_REPLY_TO` et `DCK_INBOUND_IMAP_USERNAME` = cette adresse, son mot de passe,
  et `DCK_INBOUND_BOITE_PARTAGEE=false` (tout e-mail non rattaché y est alors conservé et signalé).
- **Gmail** (ex. `dcknowing@gmail.com`) : `DCK_INBOUND_IMAP_HOST=imap.gmail.com`, port `993`, `ssl`,
  identifiant = l'adresse Gmail, mot de passe = **mot de passe d'application** (compte Google, Sécurité,
  validation en deux étapes activée, « Mots de passe des applications »), IMAP activé dans les
  paramètres Gmail. `Traites` devient un libellé Gmail. Garder `DCK_INBOUND_BOITE_PARTAGEE=true`.
- **Autre hébergeur** : son hôte IMAP, port 993 / `ssl` (ou 143 / `tls`). En cas d'erreur de certificat,
  utiliser le nom d'hôte du certificat ; `DCK_INBOUND_IMAP_VALIDATE_CERT=false` en dernier recours.
- Si l'adresse d'expédition (`MAIL_FROM_ADDRESS`) diffère et que d'autres adresses du cabinet écrivent
  dans la boîte, les lister dans `DCK_INBOUND_ADRESSES_CABINET` (séparées par des virgules) pour éviter
  les boucles.

### Webhook plutôt qu'IMAP

Si un fournisseur (Brevo, Mailgun, Postmark…) reçoit les e-mails de l'adresse de réception, il peut les
pousser vers `POST /webhooks/email-entrant` : renseigner `DCK_INBOUND_WEBHOOK_SECRET` (valeur longue,
`openssl rand -hex 32`), transmise dans l'en-tête `X-Webhook-Secret`. Format attendu et adaptation au
format du fournisseur : `docs/creation/reception-emails.md` §3. On peut alors laisser
`DCK_INBOUND_IMAP_PASSWORD` vide.

## Tester de bout en bout (10 minutes)

1. `php artisan formalisation:verifier --email=vous@exemple.com` : vous recevez un e-mail de test et un
   **exemple d'e-mail de confirmation** (dossier fictif `CRE-0000-00000`, non enregistré).
2. Sur le site, remplir `/creation` avec **votre** adresse et la forme SARL : message de succès habituel ;
   l'équipe reçoit sa notification ; vous ne recevez encore rien.
3. Attendre 5 minutes (cron) : vous recevez « Nous avons bien reçu votre demande de formalisation –
   DC-KNOWING [CRE-…] ». Dans `/admin/creations`, le dossier est « En attente de réponse du prospect ».
   Sans attendre : `php artisan creation:envoyer-confirmations` n'envoie qu'après l'échéance.
4. **Répondre** à cet e-mail depuis votre messagerie avec un PDF joint.
5. Attendre la relève (5 minutes) ou lancer `php artisan creation:relever-reponses` : le dossier passe en
   « Documents reçus », la réponse et le PDF apparaissent dans la fiche, l'équipe est prévenue, et le
   message est rangé dans le libellé `Traites` de la boîte de réponse.
6. Clore ou annuler le dossier de test depuis la fiche.

Commandes utiles : `php artisan schedule:list` (les trois tâches `creation:*` doivent apparaître),
`php artisan formalisation:verifier`.

## Dépannage

| Symptôme | Cause probable | Que faire |
|---|---|---|
| Aucun e-mail de confirmation ne part | cron absent, ou `MAIL_MAILER=log` | `formalisation:verifier` signale « confirmation(s) en retard » ou `MAIL_MAILER` ; vérifier la tâche cron du panneau LWS |
| Dossier en « Échec (5 essais) » (vue « Échecs d'envoi », tableau de bord) | SMTP refusé, adresse du prospect invalide | lire « Dernière erreur » dans la fiche, corriger SMTP ou appeler le prospect, puis **Envoyer maintenant**. L'équipe a reçu une alerte |
| Les réponses n'arrivent pas dans le portail | mot de passe IMAP vide ou faux, hôte erroné, Reply-To différent de la boîte relevée | `formalisation:verifier` (section IMAP) ; journal `/admin/journal` (« relève de la boîte de réception ») |
| « Relève IMAP impossible : connection failed » | hôte, port ou chiffrement | essayer l'hôte donné par LWS ; port 993 + `ssl` |
| Une réponse est dans « E-mails non rattachés » | le prospect a écrit d'une autre adresse sans garder la référence | `/admin/creations/emails-non-rattaches` : **Rattacher à ce dossier** avec la référence `CRE-…`, ou **Écarter** |
| Un « avis de non-remise » apparaît | adresse du prospect erronée | appeler le prospect ; corriger n'est pas possible dans le portail : faire une nouvelle demande si besoin |
| Une pièce jointe manque | type refusé (seuls pdf, jpg, png, doc(x), xls(x), odt) ou plus de 10 Mo | la fiche la liste en « Pièces écartées » ; la demander dans un autre format (bouton « Demander des pièces manquantes ») |
| Un vieil e-mail n'a pas été repris | normal : la première relève part du moment de l'activation | le rattacher à la main n'est possible que pour les e-mails relevés ; transmettre l'information au conseiller |

## Fichiers utiles

- Réglages : `config/creation.php` (formes, documents par forme, statuts, délais, réception).
- Contenu de l'e-mail : `resources/views/emails/creation/client.blade.php` (et `client-texte`),
  questions : `app/Support/ContenuFormalisation.php`.
- Envoi différé : `app/Services/CreationDossiers.php`, commande `creation:envoyer-confirmations`.
- Réception : `app/Services/ReponsesEntrantes.php`, `app/Services/BoiteReceptionImap.php`,
  `app/Http/Controllers/WebhookEmailEntrantController.php`.
- Pièces jointes reçues : `storage/app/private/dossiers-creation/` et `storage/app/private/emails-entrants/`
  (à sauvegarder).
- Tests : `tests/Feature/FormalisationSuiviEmailTest.php`, `tests/Feature/Admin/FormalisationAdminTest.php`.
