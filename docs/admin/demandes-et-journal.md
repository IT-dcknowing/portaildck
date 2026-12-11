# Back-office : demandes, journal et tableau de bord

Espace réservé aux administrateurs (`/admin`, compte `users.role = admin`, créé avec `php artisan admin:creer`).

## Tableau de bord (`/admin`)

Chiffres réels, calculés à chaque affichage :

- demandes reçues au total, demandes des 7 derniers jours, demandes non lues ;
- articles publiés et actualités publiées : publications du back-office (table `publications`, statut `publie` et date de publication passée) **plus** les contenus existants en fichiers (articles du centre de ressources, actualités de `config/actualites.php`), signalés sous le chiffre ;
- dernières demandes, dernières opérations administratives (journal), accès rapides vers les modules disponibles.

## Demandes (`/admin/demandes`)

Chaque soumission d'un formulaire public est conservée telle qu'envoyée dans la table `demandes` :

| Formulaire | Type | Moment de l'enregistrement |
|---|---|---|
| Création, modification, radiation d'entreprise | `creation`, `modification`, `radiation` | à l'envoi |
| Devis (`/quote/submit`), contact, pré-inscription formation | `devis`, `contact`, `formation` | à l'envoi |
| Inscription à un événement | `evenement` | à l'envoi |
| Adhésion CGA en ligne | `cga` | à la validation du dossier (émission du ticket), pas à chaque étape |
| Rappel demandé à l'assistant (`/api/callback`) | `rappel` | à l'envoi |

Ce qui est conservé : référence `DEM-AAAA-NNNNN` (séquence annuelle), formulaire, offre ou prestation (clé et libellé), nom, entreprise, e-mail, téléphone, **toutes les réponses en JSON** (champs conditionnels et personnalisés compris, sans jeton ni mot de passe ; pour un fichier : nom d'origine, taille, type et emplacement de stockage s'il est conservé), instantané des libellés des champs, page d'envoi, adresse du formulaire, navigateur, provenance marketing, lien vers l'enregistrement d'origine (table et identifiant).

L'enregistrement ne bloque jamais le visiteur : en cas d'échec, le formulaire fonctionne comme avant et l'erreur est notée dans le journal (catégories « Formulaires » et « Technique »).

### Provenance marketing

Quand un visiteur arrive sur une page avec `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `gclid` ou `fbclid`, ces valeurs, la page d'arrivée et le site d'origine (referer externe) sont gardés dans sa session (middleware `CaptureProvenance`, aucun cookie supplémentaire). Ils sont joints à la demande qu'il envoie ensuite.

### Utilisation

- **Liste** : identifiant, nom, entreprise, coordonnées, offre, date et heure (heure d'Abidjan), état. Les demandes non lues sont en gras.
- **Recherche** (nom, entreprise, e-mail, téléphone, référence, offre, contenu des réponses) et **filtres** : du / au, formulaire, offre ou prestation, état lu / non lu.
- **Fiche** : toutes les réponses (libellé lisible si connu, sinon la clé du champ), date et heure exactes, page d'envoi, provenance. L'ouverture marque la demande comme lue (journalisé). Bouton « Marquer non lue ».
- **Export CSV** : bouton « Exporter en CSV », reprend les filtres affichés. Fichier UTF-8 avec BOM, séparateur `;` (ouverture directe dans Excel en français). Colonnes principales, UTM, puis les réponses complètes en JSON. Chaque export est journalisé.

Les libellés des champs sont dans `config/demandes.php`. Un instantané est enregistré avec chaque demande : si un formulaire change, les anciennes demandes restent lisibles.

Pas de suppression ni de suivi commercial dans ce module.

### Reprise des anciennes soumissions

```bash
php artisan demandes:importer-anciennes --simulation   # compte ce qui serait repris
php artisan demandes:importer-anciennes                # importe
```

Tables lues si elles existent : `client_cga`, `adhesion_requests` (dossiers validés seulement, avec pièces et tickets), `entreprises` (avec le suivi `demande_entreprises`), `companies`, `modifications_entreprise`, `radiations`, `inscriptions_evenements`.

Toutes les colonnes de chaque ligne sont conservées dans les réponses, la date d'origine est gardée, la source est marquée « Import ». La commande peut être relancée sans risque : une ligne déjà reprise (même table, même identifiant), ou déjà enregistrée en direct, est ignorée.

## Journal (`/admin/journal`)

Consultation seule des activités : administration (connexions, consultations, exports, publications…), formulaires (référence de la demande, résultat, erreur éventuelle, sans donnée personnelle) et technique (erreurs d'enregistrement, erreurs serveur…).

Filtres : période (du / au), catégorie, type d'événement, résultat, recherche texte. Pour chaque entrée : date et heure, acteur, action, élément concerné, résultat, message et détails.

Les entrées ne peuvent être ni modifiées ni supprimées : aucune route d'écriture, et le modèle `JournalActivite` refuse toute modification.
