# Centre de ressources — publier un article expert

Les articles du centre de ressources (`/ressources`) sont des fichiers Markdown
rangés dans ce dossier, un fichier par article, avec un en-tête YAML entre deux
lignes `---`. Les fichiers `README.md` et ceux qui commencent par `_` sont ignorés.

Le modèle complet est `exemple-gabarit.md` (statut `brouillon`, jamais publié).

## 1. Déclarer l'auteur (et le relecteur)

Dans `config/experts.php`, compléter une entrée par expert :
`nom`, `fonction`, `qualifications` (exactes et vérifiées), `biographie`,
`photo` (chemin dans `public/`, facultatif), `linkedin` (profil **officiel**,
facultatif), `domaines`, `mis_a_jour`.

Un expert n'est publié (page `/experts/{slug}`) **que si `nom`, `fonction` et
`biographie` sont renseignés**. Un article dont l'auteur n'est pas publié reste
invisible, quel que soit son statut.

## 2. Rédiger l'article

1. Copier `exemple-gabarit.md` sous un nouveau nom, par ex. `mon-sujet.md`.
2. Remplir l'en-tête :

| Champ | Rôle |
| --- | --- |
| `titre` | H1 : la question ou le besoin réel du lecteur. |
| `slug` | URL `/ressources/{slug}` (minuscules, tirets). Ne plus le changer une fois publié. |
| `resume` | Réponse courte de 2 à 4 phrases (chapô, meta description, JSON-LD). |
| `axe` | Thématique : `fiscalite`, `comptabilite-ohada`, `paie-rh`, `juridique` (voir `config/ressources.php`). |
| `categorie` | Libellé affiché au-dessus du titre (facultatif, sinon le nom de l'axe). |
| `auteur` / `relecteur` | Slugs d'experts de `config/experts.php` (relecteur facultatif). |
| `publie_le` | Date de première publication, `AAAA-MM-JJ` (ou `AAAA-MM-JJTHH:MM:SS`). Ne change plus. |
| `mis_a_jour` | Date de la dernière modification **substantielle** (voir §4). |
| `derniere_verification` | Date du dernier contrôle des règles et des sources. |
| `prochaine_revision` | Date à laquelle l'article doit être revérifié. |
| `statut` | `publie`, `brouillon`, `a_verifier` ou `archive` (voir §3). |
| `remplace_par` | Pour un article archivé : slug de l'article qui le remplace. |
| `sources` | Liste : `intitule`, `autorite`, `reference` (article ou section cité), `url` (https), `consulte_le`. |
| `a_retenir` | Liste de points essentiels (encadré « À retenir »). |
| `faq` | Liste `question` / `reponse` : vraies questions de clients, réponses complètes. |
| `liens` | Liens contextuels : `libelle` + `route` (nom de route du portail) **ou** `url` (https). |
| `image` / `image_alt` | Visuel facultatif (chemin dans `public/`) et son texte alternatif. |

3. Rédiger le corps en Markdown sous l'en-tête :
   - commencer directement par des titres `##` (le H1 est le `titre`) ;
   - chaque `##` devient une entrée du sommaire avec une ancre stable tirée du
     titre (modifier un titre change son ancre) ; `###` pour les sous-parties ;
   - listes, tableaux et liens Markdown sont acceptés ; le HTML brut est neutralisé ;
   - les sections « À retenir », « Questions fréquentes », « Sources officielles »,
     « Pour aller plus loin », « Dernière vérification » et l'avertissement de
     portée sont ajoutés automatiquement : ne pas les réécrire dans le corps.

## 3. Statuts

| Statut | Production | Environnement local |
| --- | --- | --- |
| `publie` (+ auteur publié) | Page visible, listée, dans le sitemap. | Idem. |
| `brouillon` | 404. | Aperçu avec bandeau « Brouillon — non publié », `noindex`. |
| `a_verifier` | 404 (article retiré le temps de la vérification). | Aperçu avec bandeau, `noindex`. |
| `archive` | Page conservée avec avertissement, `noindex`, absente des listes. | Idem. |

Avant de passer un article en `publie` : aucune mention `[À remplacer]`, au moins
une source primaire avec sa date de consultation, `derniere_verification`
renseignée, auteur publié.

## 4. Mise à jour d'un article (politique §7.3 du cahier des charges)

- Changement de règle, de seuil, de procédure, ajout ou correction de fond :
  mettre à jour le texte, les sources, `derniere_verification` **et** `mis_a_jour`.
  `publie_le` ne change jamais.
- Simple contrôle sans changement de fond : mettre à jour `derniere_verification`
  (et `prochaine_revision`) **uniquement** ; ne pas toucher à `mis_a_jour`.
- Correction de typographie ou de mise en forme : ne changer aucune date.
- Texte officiel abrogé : signaler son statut dans l'article et renvoyer vers le
  texte en vigueur ; un article obsolète passe en `archive` avec `remplace_par`.

## 5. Registre des articles

```
php artisan ressources:registre          # tableau : URL, thème, auteur, relecteur, sources, vérification, révision, statut, alertes
php artisan ressources:registre --csv    # même registre au format CSV (à ouvrir dans un tableur)
```

Le registre signale : auteur ou relecteur non publié, article publié sans source
ou sans date de vérification, révision dépassée, texte `[À remplacer]` restant et
marques `[À valider]` (point de fond à confirmer, à lever avant publication).
En environnement local, la page `/ressources` affiche aussi les contenus non publiés.

## 6. Recueil des 18 articles piliers

Les 18 articles du recueil (6 piliers) sont publiés et signés par le cabinet (auteur `dc-knowing`, sans relecteur
nominatif). Le journal de validation, avec les écarts à confirmer, est dans `docs/seo/recueil-validation.md`.
