# Back-office : articles, actualités et médias

Espace réservé aux administrateurs (`/admin`, compte `users.role = admin`).
Menu : **Articles**, **Actualités**, **Médias**.

## 1. Publier un article en collant du HTML

1. *Articles* > **Nouvel article**.
2. Saisir le **titre** : le **slug** (adresse `/ressources/{slug}`) se remplit tout seul ; il reste modifiable
   (minuscules sans accent, chiffres, tirets). Un slug déjà utilisé par un article existant du centre de
   ressources (fichiers Markdown) ou par une autre publication est refusé.
3. Coller le **code HTML** du contenu. Le gabarit ajoute déjà le titre (H1), l'image de couverture, le fil
   d'Ariane, la barre de partage et le sommaire (construit à partir des `<h2>`) : commencer les intertitres en `<h2>`.
4. Facultatif : **CSS complémentaire** (voir §2), **image de couverture** (bibliothèque ou import direct) et son
   **texte alternatif**, **thématique** (rubrique du centre de ressources), **titre SEO**, **meta description**,
   **image de partage** (sinon l'image de couverture est utilisée pour les réseaux sociaux).
5. **Prévisualiser** ouvre un nouvel onglet avec le rendu exact de la page publique (même gabarit, même
   filtrage, même CSS isolé), avec un bandeau « Aperçu non publié », sans indexation ni mesure d'audience.
   Fonctionne aussi avant tout enregistrement.
6. **Enregistrer en brouillon**, **Publier maintenant** ou **Programmer à la date choisie**.

Les actualités (`/actualites/{slug}`) fonctionnent exactement de la même façon (module *Actualités*, photo
principale affichée en tête de page, à côté du titre). Les actualités et événements déclarés dans
`config/actualites.php` (Journées Portes Ouvertes…) restent prioritaires et inchangés.

## 2. CSS complémentaire isolé

Chaque publication est affichée dans un conteneur propre, `.dk-pub-{id}` (le n° est indiqué sous le champ CSS).
Toutes les règles saisies sont automatiquement préfixées par ce conteneur, y compris dans `@media`,
`@supports` et `@container` : elles ne peuvent pas toucher l'en-tête, le pied de page ni le reste du site.

- `body`, `html` et `:root` visent le conteneur du contenu (ex. `body { color:#111 }` devient `.dk-pub-12 { color:#111 }`) ;
- les noms d'animation `@keyframes` sont rendus propres à la publication ;
- un bloc `<style>` collé dans le HTML est traité comme le CSS complémentaire.

## 3. Statuts, programmation, dépublication

| État affiché | Signification | Visible publiquement |
|---|---|---|
| Brouillon | en préparation, ou dépublié | non (404) |
| Programmé | statut publié avec une date future | non, jusqu'à la date (mise en ligne automatique, sans tâche planifiée) |
| Publié | date de publication passée | oui (liste, page, sitemap, llms.txt) |
| Archivé | retiré du site, conservé dans l'administration | non (404) |

- Heure de programmation : heure d'Abidjan (GMT).
- **Enregistrer les modifications** sur un contenu publié le met à jour immédiatement (la date de première
  publication est conservée ; la date de mise à jour sert de `lastmod` dans le sitemap).
- **Dépublier** = retour en brouillon. **Supprimer** demande une confirmation ; le slug redevient libre et
  l'historique des versions est conservé en base.
- SEO : titre SEO (sinon le titre), meta description (sinon le début du texte), URL canonique sur
  `https://portaildck.dc-knowing.com`, image Open Graph (image de partage ou couverture), données
  structurées `Article` (ressources) ou `NewsArticle` (actualités), entrée dans `sitemap-ressources.xml`
  (articles) ou `sitemap-pages.xml` (actualités) et dans `llms.txt`. Pour notifier Bing après publication :
  `php artisan seo:indexnow https://portaildck.dc-knowing.com/ressources/{slug}`.

## 4. Versions et restauration

Chaque enregistrement qui modifie le contenu (titre, slug, SEO, HTML, CSS, images) crée une version complète
(auteur, date). Bouton **Versions** sur la fiche : consulter une version (HTML et CSS d'origine) puis
**Restaurer**. La restauration crée une nouvelle version (rien n'est perdu), ne change ni le statut ni la date
de publication, et est inscrite au journal.

## 5. Bibliothèque de médias

- Formats acceptés : JPG, PNG, WebP, GIF, 8 Mo maximum. **SVG refusé** (peut contenir du script). Le contenu du
  fichier est contrôlé (un faux fichier renommé en .jpg est refusé).
- Chaque image est **ré-encodée en WebP** (qualité 82, largeur limitée à 2000 px, orientation des photos de
  téléphone corrigée). Le ré-encodage supprime toutes les métadonnées (EXIF, GPS…). Un GIF animé devient une
  image fixe. L'AVIF n'est pas disponible sur le serveur (GD sans AVIF).
- Grille : aperçu, nom, URL copiable (à coller dans le HTML : `<img src="/medias/…" alt="…">`), dimensions,
  poids, texte alternatif modifiable, liste des publications qui l'utilisent.
- **Suppression refusée** si l'image est utilisée (image principale, image de partage ou présente dans le HTML
  ou le CSS) par une page publiée ou programmée ; la liste des pages concernées est affichée.
- Stockage : `public/medias/AAAA/MM/` (servi directement par le site ; pas de `storage:link`, non garanti chez
  LWS). Ce dossier n'est **pas versionné** (`.gitignore`) : **l'inclure dans les sauvegardes**, avec la base
  de données (tables `publications`, `publication_versions`, `medias`). Le dossier doit être accessible en
  écriture par le serveur web. Variable facultative : `DCK_MEDIAS_DOSSIER`.

## 6. Ce qui est filtré pour la sécurité

Le HTML saisi est conservé tel quel en base (`publications.html`) pour que l'administrateur retrouve son code ;
la page publique affiche une version assainie (`html_assaini`, recalculée à chaque enregistrement), par liste
blanche (symfony/html-sanitizer).

Conservés : titres, paragraphes, listes, tableaux (colspan, rowspan…), liens (http, https, mailto, tel, chemins
du site), images (https, chemins du site, `data:image`), citations, `figure`/`figcaption`,
`section`/`article`/`aside`/`header`/`footer`/`div`/`span`, `details`/`summary`, `video`/`audio`, attributs
`class`, `id`, `style` (déclarations sûres), `title`, `lang`, `role`, `aria-*` courants.

Supprimés : `script`, `noscript`, `template`, `object`, `embed`, formulaires (`form`, `input`, `button`,
`select`, `textarea`), `meta`, `base`, `link`, `title`, `svg`, `math`, `canvas`, tout attribut d'événement
(`onclick`, `onerror`…), liens `javascript:`, `vbscript:`, `data:` (hors images), déclarations `style`
contenant `expression()`, `javascript:`, `behavior`, `-moz-binding` ou une `url()` non autorisée.
`<iframe>` : uniquement YouTube, Vimeo et Google Maps (`/maps/embed`), en https, isolées par `sandbox`.

CSS : `@import`, `@charset`, `@namespace`, `@page` retirés ; `expression()`, `javascript:`, `behavior`,
échappements `\` et `url()` vers autre chose que `https:`, un chemin du site ou `data:image` retirés ;
le caractère `<` est neutralisé (impossible de fermer la balise `<style>`).

Journal (catégorie Administration) : création, modification, publication, programmation, dépublication,
archivage, suppression, restauration de version, import / modification / suppression de média, avec leur
résultat ; les erreurs d'enregistrement et d'import sont aussi inscrites en catégorie Technique.
