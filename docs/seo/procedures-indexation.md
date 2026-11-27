# Procédures d'indexation — Google, Bing, IndexNow (cahier des charges §4)

> Ces actions se font **dans les consoles des moteurs**, avec un compte appartenant à l'entreprise
> (pas uniquement celui d'un prestataire). Le code fournit les fichiers ; il ne peut pas valider les propriétés.

## 1. Google Search Console
1. Ajouter une propriété **Domaine** pour `dc-knowing.com` (validation par enregistrement DNS TXT chez le
   registraire). Elle couvre `portaildck.dc-knowing.com`, `rhflow.dc-knowing.com` et les autres sous-domaines.
2. Ajouter si utile des propriétés **Préfixe d'URL** par produit (ex. `https://rhflow.dc-knowing.com/`) pour des
   rapports dédiés. Tout domaine Suite Flow qui n'est pas sous `dc-knowing.com` doit être vérifié séparément.
3. Menu **Sitemaps** : soumettre `https://portaildck.dc-knowing.com/sitemap_index.xml`.
4. **Inspection d'URL** : accueil, `/cga`, `/formation`, `/nos-offres`, `/actualites`, chaque article important →
   « Tester l'URL en direct » (vérifier H1, contenu, canonical, JSON-LD dans le HTML rendu) → « Demander
   l'indexation » après une publication ou une mise à jour importante (ne garantit pas l'indexation).
5. Rapports à suivre : Indexation des pages, Sitemaps, Core Web Vitals, Actions manuelles, Problèmes de sécurité,
   Améliorations (données structurées).
6. **Paramètres › IA générative de la recherche** : vérifier que le site n'est pas exclu si la direction veut être
   cité dans AI Overviews / AI Mode (voir `decisions.md`).

## 2. Bing Webmaster Tools
1. Créer la propriété (import possible depuis Search Console).
2. Soumettre le même `sitemap_index.xml`.
3. Suivre Exploration, Indexation et le rapport **AI Performance** lorsqu'il est disponible.

## 3. IndexNow (Bing, Yandex, Seznam… — pas Google)
1. Générer une clé (32 caractères hexadécimaux) et la mettre dans `.env` : `INDEXNOW_KEY=...`.
   Le portail sert alors automatiquement `https://portaildck.dc-knowing.com/<clé>.txt`.
2. Après une publication / mise à jour / suppression :
   `php artisan seo:indexnow https://portaildck.dc-knowing.com/ressources/mon-article`
   (sans argument : toutes les URL du sitemap).
3. IndexNow signale les changements ; il ne garantit ni indexation ni classement. Google reste géré par Search Console.

## 4. Après chaque déploiement
- `https://portaildck.dc-knowing.com/robots.txt` et `/sitemap_index.xml` répondent 200 (navigateur + `curl -I`).
- Aucune page de production ne contient `noindex` par erreur (sauf 404, brouillons, pages vides volontaires).
- Le WAF/CDN de l'hébergeur ne bloque pas Googlebot, Bingbot, OAI-SearchBot, PerplexityBot, Claude-SearchBot
  (vérifier les règles « bot protection » ; autoriser les plages d'IP publiées par OpenAI et Perplexity si besoin).
- Le domaine racine `dc-knowing.com` répondait **403** lors de l'audit : confirmer son rôle (redirection vers le
  portail ?) et sa configuration WAF.
