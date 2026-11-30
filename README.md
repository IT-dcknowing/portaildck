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
(`config/ressources.php`) et signés par le cabinet (`config/experts.php`, entrée `dc-knowing`). Les 18 articles du
recueil d'articles piliers sont publiés ; leur journal de validation est dans `docs/seo/recueil-validation.md`.
`php artisan ressources:registre` liste l'état de chaque article.

## Design system v3

Référence : fichier de design « accueil-dc-knowing-final.html » (Montserrat, cartes arrondies 24 / 28 px,
fond quadrillé, pastilles, animations pilotées par le défilement).

- `public/css/design-system.css` : tokens (couleurs noir / blanc / jaune `#FFD700`, or foncé `#785C03`
  pour le texte doré, rayons 14 / 24 / 28 px, police Montserrat).
- `public/css/dk-design.css` : animations et composants du design (`dk-btn`, `dk-card`, `dk-reveal`,
  `dk-stack` pour les situations types, `dk-marquee2` pour le bandeau de logos, etc.), repris à l'identique.
- `public/css/dk-components.css` : composants de l'accueil (en-tête, hero et pile de cartes, services,
  offres, Suite Flow, contact, pied de page, assistant, fenêtres de souscription).
- `public/css/dk-legacy.css` : styles conservés de l'ancien accueil pour les offres, les devis, l'assistant
  et les fenêtres (restylés par `dk-components.css`).
- `public/css/dk-pages.css` : habillage des pages intérieures (CGA, formation, formulaires, offres,
  actualités, ressources, 404) par-dessus `main.css` et `portal.css`.
- `partials/dk-header.blade.php`, `partials/dk-footer.blade.php`, `partials/dk-head.blade.php` : en-tête,
  pied de page et chargement des styles communs aux pages intérieures.
- `public/js/dk-home.js` : menu mobile, compteurs et pile de cartes du hero (respecte
  `prefers-reduced-motion`).
- Images : `public/images/dk/` (logo, logos de La Suite Flow, logos clients) ; la liste des clients
  affichés est `config/clients.php`, celle des solutions Flow `config/dck.php`.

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
