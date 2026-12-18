# Mise en ligne du portail DC-KNOWING (Laravel 12)

À destination du développeur qui déploie. Branche à déployer : **`main`**.
Aucune compilation front n'est nécessaire (pas de `npm`, pas de Vite) : les CSS et JS sont déjà dans `public/`.

## 1. Prérequis serveur

- PHP **8.2 ou plus**, avec les extensions : `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl`,
  `intl`, `zip`, `gd`, `pdo_mysql` (ou `pdo_sqlite`).
- Composer 2, MySQL / MariaDB (ou SQLite pour un petit site).
- La racine web du site doit pointer sur le dossier **`public/`** (jamais sur la racine du dépôt).
- Les dossiers `storage/` et `bootstrap/cache/` doivent être **accessibles en écriture** par l'utilisateur du serveur web.
- HTTPS actif (les en-têtes de sécurité et HSTS s'appliquent en production).

## 2. Première installation (dans cet ordre)

```bash
git clone https://github.com/IT-dcknowing/portaildck.git
cd portaildck
git checkout main
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
```

Éditer `.env` : remplacer chaque `A_REMPLIR` (voir §3), puis :

```bash
php artisan key:generate        # UNE SEULE FOIS : ne jamais le relancer ensuite (invalide les sessions)
php artisan migrate --force     # crée les tables (formulaires, inscriptions, sessions, cache…)
php artisan optimize            # met en cache config, routes, vues et événements
```

Ne **pas** lancer `php artisan db:seed` en production : le seeder crée un faux utilisateur de test.
Ne **pas** utiliser `php artisan serve` en production (réservé au développement).

## 3. Fichier `.env` de production

`.env.production.example` est **déjà prérempli** (URL, mode production, adresses du cabinet, réglages SEO, liens Suite Flow).
Il ne reste à fournir que les secrets, marqués `A_REMPLIR` : base de données, serveur SMTP, clé OpenRouter, et la clé de l'application
(`php artisan key:generate`). Rappel des lignes importantes :

| Variable | Valeur en production |
|---|---|
| `APP_NAME` | `DC-KNOWING` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (jamais `true` en ligne) |
| `APP_URL` | `https://portaildck.dc-knowing.com` |
| `DCK_CANONICAL_URL` | `https://portaildck.dc-knowing.com` |
| `LOG_LEVEL` | `warning` |
| `DB_CONNECTION` | `mysql` (puis `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) |
| `MAIL_MAILER` | `smtp` (puis `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME` selon le fournisseur) |
| `MAIL_FROM_ADDRESS` | une adresse du domaine dc-knowing.com (ex. `infos@dc-knowing.com`) |
| `MAIL_FROM_NAME` | `DC-KNOWING` |
| `DCK_NOTIFY_RECIPIENTS` | adresses internes qui reçoivent les demandes, séparées par des virgules |
| `OPENROUTER_API_KEY` | la clé OpenRouter de l'assistant IA (jamais dans git) |
| `DCK_FORMALISATION_REPLY_TO` | adresse où les prospects répondent à l'e-mail de confirmation de formalisation ; préréglée à `dcknowing@gmail.com` (copie cachée de chaque envoi à cette adresse) |
| `DCK_CREATION_CONSEILLER` | e-mail du compte administrateur attribué par défaut aux demandes de formalisation ; vide = l'équipe est prévenue |
| `DCK_INBOUND_IMAP_PASSWORD` | facultatif : mot de passe d'application Gmail de dcknowing@gmail.com pour la relève automatique des réponses (hôte `imap.gmail.com`, port 993, ssl : préréglés). Vide = les réponses arrivent simplement dans la boîte Gmail |
| `DCK_INBOUND_WEBHOOK_SECRET` | secret du webhook `/webhooks/email-entrant` (fournisseur de messagerie) ; vide = webhook désactivé |
| `INDEXNOW_KEY` | clé IndexNow (8 à 128 caractères `a-zA-Z0-9-`), facultatif |
| `GA4_MEASUREMENT_ID`, `META_PIXEL_ID` | facultatifs ; vides = aucun script de mesure |

Sans `MAIL_MAILER=smtp` correctement renseigné, **aucun e-mail de formulaire n'est envoyé** (le mode `log` écrit seulement dans les journaux).
Sans `OPENROUTER_API_KEY`, l'assistant répond par une erreur et propose WhatsApp / téléphone.
`SESSION_DRIVER=database`, `CACHE_STORE=database` et `QUEUE_CONNECTION=database` fonctionnent après `migrate` ;
le site n'utilise pas de file d'attente (pas de `queue:work`).

**Tâche planifiée (obligatoire depuis l'adhésion CGA en ligne)** : les relances J+3 et J+7 des tickets d'adhésion non payés
et leur passage au statut « Abandonné » à la date limite sont lancés par le planificateur de Laravel
(`cga:relancer-tickets`, chaque jour à 8 h 17, heure d'Abidjan). Ajouter dans le panneau LWS (tâches cron) :

```
* * * * * cd /chemin/vers/portaildck && php artisan schedule:run >> /dev/null 2>&1
```

La même tâche cron fait aussi tourner le suivi des **demandes de formalisation** (`docs/creation/back-office.md`) :
l'e-mail de confirmation envoyé au prospect 5 minutes après sa demande (`creation:envoyer-confirmations`, chaque minute),
la relève IMAP de ses réponses (`creation:relever-reponses`, toutes les 5 minutes, dès que `DCK_INBOUND_IMAP_PASSWORD` est renseigné)
et l'alerte au cabinet des prospects sans réponse depuis 5 jours (`creation:alerter-sans-reponse`, 8 h 41).
**Sans cron, aucun e-mail de confirmation ne part.** Mise en service pas à pas et diagnostic
(`php artisan formalisation:verifier`) : **[docs/creation/MISE-EN-SERVICE-FORMALISATION.md](creation/MISE-EN-SERVICE-FORMALISATION.md)**. Les pièces jointes reçues sont rangées dans
`storage/app/private/dossiers-creation/` et `storage/app/private/emails-entrants/` : à inclure dans les sauvegardes.

Les prix (droit d'adhésion, socle, cotisation, plafond, validité du ticket, frais hors honoraires) sont dans la table
`fee_settings`, remplie par `php artisan migrate --force` (aucun `db:seed` nécessaire) et exposée en lecture sur `/api/tarifs`.
Les pièces téléversées sont rangées dans `storage/app/private/adhesions-cga/` (jamais dans `public/`) : à inclure dans les sauvegardes.

## 4. À chaque mise à jour du site

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

Toute modification du `.env` demande de relancer `php artisan optimize` (la configuration est mise en cache).

## 4 bis. Mise en service du back-office (/admin), une seule fois

```bash
php artisan migrate --force                        # tables du back-office (demandes, journal, publications, médias)
php artisan admin:creer it.dcknowing@gmail.com --nom="IT DC-KNOWING"  # compte administrateur définitif (saisir le mot de passe convenu)
php artisan demandes:importer-anciennes --simulation   # voir ce qui serait repris
php artisan demandes:importer-anciennes                # reprendre les anciennes demandes (sans doublon)
mkdir -p public/medias && chmod 775 public/medias  # images importées depuis l'administration
```

- Il n'y a aucune inscription publique : seuls les comptes créés par `admin:creer` accèdent à `/admin`.
  Le mot de passe se saisit au clavier (il n'est jamais écrit dans le code ni dans Git). Relancer la
  même commande sur une adresse existante change son mot de passe.
  `php artisan admin:creer adresse@… --retirer` retire un accès.
- Le dossier `public/medias/` (images importées) n'est pas dans Git : il doit être inclus dans les
  sauvegardes LWS, avec la base de données.
- Google Tag Manager (`GTM-KR238HPC`) est actif par défaut ; `GTM_CONTAINER_ID=` dans le `.env` le coupe.
  Réglages côté GTM : `docs/admin/google-tag-manager.md`.
- Notices : `docs/admin/demandes-et-journal.md`, `docs/admin/articles-actualites-medias.md`.

## 5. Vérifications après la mise en ligne

1. Ouvrir l'accueil, `/nos-offres`, `/cga`, `/formation`, `/creation`, `/actualites`, `/ressources` : chaque page répond 200.
2. Envoyer le formulaire de contact de l'accueil : l'équipe reçoit l'e-mail et le client reçoit la confirmation.
3. Ouvrir l'assistant (bouton rond en bas à droite) et poser une question.
4. `https://…/robots.txt`, `/sitemap_index.xml` et `/llms.txt` répondent 200.
5. `php artisan ressources:registre` : aucune alerte sur les articles publiés.
6. Une fois le site en ligne et la clé `INDEXNOW_KEY` renseignée : `php artisan seo:indexnow`.
7. `/admin` redirige vers la page de connexion ; après connexion, le tableau de bord affiche les chiffres.
8. Aperçu Google Tag Manager (Tag Assistant) sur l'accueil : la balise est détectée.

## 6. Documents utiles

- `README.md` : pages, formulaires, design system, tests.
- `resources/content/ressources/README.md` : publier un article ; `docs/seo/` : procédures SEO et points à valider.
- `php artisan test` (avec un `.env` de développement) : 249 tests.
