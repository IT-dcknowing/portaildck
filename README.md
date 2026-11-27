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

## Formulaires

Tous les formulaires passent par `App\Services\FormSubmission` :

1. enregistrement en base (une panne de base ne bloque pas la suite) ;
2. e-mail à l'équipe (`config/dck.php`, « répondre » écrit au client) ;
3. e-mail de confirmation au client (`emails/client_confirmation`).

Côté navigateur, `public/js/forms.js` valide chaque étape, ramène à l'étape à
corriger et évite le double envoi ; `partials/form-feedback` affiche le
résultat et restaure la saisie en cas d'erreur.

## Design system

`public/css/design-system.css` est la source unique des couleurs (noir & or),
de la typographie (Montserrat) et des composants. Ne pas redéfinir `:root`
dans les pages.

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
