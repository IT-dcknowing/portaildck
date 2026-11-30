# Inventaire des URL et plan de redirection (cahier des charges §11, lot I)

Domaine public actuel : `https://portaildck.dc-knowing.com` (domaine canonique **à valider par la direction**,
voir `decisions.md`). La refonte (branding v2, nettoyage, SEO) **ne change aucune URL publique existante** :
conformément à la recommandation §11, on garde le même domaine et les mêmes chemins.

## Pages publiques indexables (200)

| URL | Page | Depuis |
|---|---|---|
| `/` | Accueil — cabinet, expertises, formules, Suite Flow, contact | existante |
| `/nos-offres` | Catalogue des offres (table `plans`) | existante |
| `/cga` | Centre de Gestion Agréé + adhésion | existante |
| `/formation` | DC Formation × DC-KNOWING Academy | existante |
| `/creation` | Création d'entreprise | existante |
| `/modification` | Modification d'entreprise | existante |
| `/radiation` | Radiation d'entreprise | existante |
| `/juridique` | Redirection 301 vers `/nos-offres` (page supprimée : doublon des formulaires création, modification, radiation) | supprimée |
| `/actualites` | Actualités & événements | **nouvelle** |
| `/actualites/{slug}` | Détail d'un événement / d'une actualité | **nouvelle** |
| `/ressources` | Centre de ressources (articles experts) | **nouvelle** |
| `/ressources/{slug}` | Article expert | **nouvelle** |
| `/experts/{slug}` | Profil d'auteur / expert | **nouvelle** |

Fichiers techniques : `/robots.txt`, `/sitemap_index.xml`, `/sitemap-pages.xml`, `/sitemap-ressources.xml`,
`/llms.txt`, `/{clé IndexNow}.txt` (si la clé est configurée).

## Anciennes URL accessibles en production avant la refonte

| Ancienne URL | Ce qu'elle faisait | Traitement | Justification |
|---|---|---|---|
| `/test-landing` | Copie exacte de l'accueil (contenu dupliqué) | **301 → `/`** | Équivalent exact (§3.2, §11.4) |
| `/test-mail` | Envoyait un e-mail de test à chaque visite | **404** | Page technique, aucun équivalent public |
| `/simulateur` | Renvoyait une erreur (vue inexistante, connexion requise) | **404** | Jamais fonctionnelle |
| `/notifications…`, `allowances…` | Routes privées protégées par connexion (sans page de connexion) | **404** | Espaces privés retirés du portail |

Aucune autre URL n'a été déplacée. Les ~30 vues supprimées lors du nettoyage n'étaient reliées à **aucune
route** : elles n'étaient pas accessibles et n'ont donc pas d'URL à rediriger.

## Contrôles après mise en ligne (§11.7)
1. Ouvrir chaque URL du tableau ci-dessus : 200 (ou 301 / 404 comme indiqué).
2. Search Console › Indexation des pages : surveiller les nouvelles 404 pendant 4 semaines.
3. Soumettre `sitemap_index.xml` dans Search Console et Bing Webmaster Tools.
4. Inspecter l'accueil, `/cga`, `/formation`, `/actualites` et le premier article publié.
