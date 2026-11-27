# Portail DC-KNOWING

Site vitrine du cabinet DC-KNOWING (Laravel 12) : une page d'accueil unique
et les pages de services. Les outils de la suite Flow (RH Flow, Compta Flow…)
sont des applications séparées, seulement liées depuis l'accueil.

## Pages

| Adresse | Vue | Rôle |
|---|---|---|
| `/` | `Modules/LandingPage/resources/views/index.blade.php` | Page unique du cabinet : services, formules, Mes devis, contact, assistant IA |
| `/nos-offres` | `resources/views/offre.blade.php` (layout `golden`) | Catalogue des offres (table `plans`) + demande de devis |
| `/cga` | `resources/views/CGA.blade.php` | Centre de Gestion Agréé + adhésion en 8 étapes |
| `/formation` | `resources/views/formation.blade.php` | DC Formation × DC-KNOWING Academy + pré-inscription |
| `/creation` | `resources/views/Creation.blade.php` | Demande de création d'entreprise |
| `/modification` | `resources/views/Modification.blade.php` | Demande de modification d'entreprise |
| `/radiation` | `resources/views/Radiation-Form.blade.php` | Demande de radiation |
| `/juridique` | `resources/views/Acte-Juridique.blade.php` | Services juridiques |
| `/actualites` | `resources/views/actualites/index.blade.php` | Actualités & événements du cabinet |
| `/actualites/{slug}` | `resources/views/actualites/show.blade.php` | Détail d'un événement (dates, lieu, affiches, inscription) |

## Formulaires

Tous les formulaires passent par `App\Services\FormSubmission` :

1. enregistrement en base (une panne de base ne bloque pas la suite) ;
2. e-mail à l'équipe (`config/dck.php`, « répondre » écrit au client) ;
3. e-mail de confirmation au client (`emails/client_confirmation`).

Côté navigateur, `public/js/forms.js` valide chaque étape, ramène à l'étape à
corriger et évite le double envoi ; `partials/form-feedback` affiche le
résultat et restaure la saisie en cas d'erreur.

## Actualités & événements

Les actualités et événements sont déclarés dans `config/actualites.php` (une
entrée = une publication, affiches dans `public/images/`). Un événement est
« à venir », « en cours » puis « terminé » selon ses dates (fuseau d'Abidjan) :
tant qu'il n'est pas terminé, un bandeau l'annonce en haut de l'accueil, et
sa page accepte les inscriptions (table `inscriptions_evenements`, e-mail à
l'équipe + confirmation au participant).

## Centre de ressources

`/ressources` : articles experts en Markdown (`resources/content/ressources/`), regroupés en six axes
(`config/ressources.php`). Les 18 articles du recueil d'articles piliers y sont intégrés au statut `a_verifier` :
invisibles en production tant que leurs sources, calculs, promesses produit, auteur et relecteur ne sont pas validés
(`docs/seo/recueil-points-a-valider.md`). `php artisan ressources:registre` liste l'état de chaque article.

## Design system (charte v2 — noir / blanc / jaune)

Référence : *Design System JPO DC-KNOWING v2.0*.

- `public/css/design-system.css` : tokens (fond blanc millimétré, encre `#000`,
  jaune `#FFD700` pour l'action, or foncé `#785C03` pour le texte doré, Sora /
  Plus Jakarta Sans / Caveat / JetBrains Mono, rayons 14/24, ombres) et
  composants de la charte (`dck-btn`, `dck-card`, `dck-in`, `dck-bdg`,
  `dck-ring`…). Les anciens noms (`--noir`, `--blanc`, `--gris`, `--ligne`,
  `--or-*`) sont des alias définis par rôle : fond, texte, carte, filet.
- `.dck-band-dark` : bandeau noir (pied de page, La Suite Flow) qui inverse
  tous les tokens dans son périmètre.
- `public/css/portal.css` : habillage des composants communs (en-tête,
  boutons, cartes, champs, titres), chargé après les styles de chaque page.
- Règles : jamais de jaune en texte sur fond blanc (or foncé ou surlignage),
  jamais de bleu, un seul mot manuscrit (Caveat) à la fois.

## SEO / GEO (fondations techniques)

- `config/seo.php` : URL canonique (`DCK_CANONICAL_URL`), registre des pages
  publiques (title, description, image, `lastmod`), entité Organisation
  (JSON-LD), profils sociaux officiels (`same_as`, vide tant qu'ils ne sont pas
  fournis), politique des robots IA, IndexNow.
- `resources/views/partials/seo/head.blade.php` : title, description,
  canonical, robots, Open Graph, Twitter, JSON-LD Organization + WebSite,
  inclus dans chaque `<head>`. Les pages du layout `golden` passent `$seo`
  depuis leur contrôleur.
- Fichiers générés : `/robots.txt`, `/sitemap_index.xml` (→ `sitemap-pages.xml`,
  `sitemap-ressources.xml`), `/llms.txt`, `/{INDEXNOW_KEY}.txt`.
- `DCK_AI_TRAINING=allow|disallow` : autorise ou exclut GPTBot, ClaudeBot,
  Google-Extended et CCBot (les robots de recherche restent autorisés).
- `php artisan seo:indexnow [url…]` : notifie IndexNow (toutes les URL du
  sitemap par défaut). Après chaque changement substantiel d'une page, mettre
  à jour son `lastmod` dans `config/seo.php`.

## Mise en production

```bash
php artisan migrate --force      # répare les tables des formulaires (sans perte)
php artisan optimize:clear
```

Variables d'environnement à vérifier dans `.env` :

- `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`,
  `MAIL_FROM_ADDRESS` (adresse du domaine dc-knowing.com), `MAIL_FROM_NAME="DC-KNOWING"`
- `DCK_NOTIFY_RECIPIENTS` (facultatif) : destinataires internes séparés par des virgules
- `DCK_CONTACT_PHONE` (facultatif) : téléphone affiché dans l'e-mail au client

## Tests

```bash
php artisan test
```

Chaque page et chaque formulaire sont couverts (`tests/Feature`).
