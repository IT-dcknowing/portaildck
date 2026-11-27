# Décisions à obtenir avant / pendant la mise en ligne (cahier des charges, conclusion)

| # | Décision | Responsable | État | Valeur appliquée par défaut dans le code |
|---|---|---|---|---|
| 1 | Domaine canonique du portail | Direction / communication | **À décider** | `https://portaildck.dc-knowing.com` (env `DCK_CANONICAL_URL`) |
| 2 | Domaine du site Suite Flow | Direction / communication | **À décider** | aucun lien publié tant qu'il est inconnu |
| 3 | Domaines officiels Compta Flow, Sell Flow, Legal Flow | Direction / informatique | **À décider** | cartes renvoyant vers « Demander une démo » (`#contact`) ; RH Flow → `https://rhflow.dc-knowing.com/` |
| 4 | Robots d'entraînement IA (GPTBot, ClaudeBot, Google-Extended, CCBot) | Direction / juridique | **À décider** | `allow` = statu quo (env `DCK_AI_TRAINING=allow|disallow`) |
| 5 | Contrôle « IA générative de la recherche » dans Search Console | Direction | **À vérifier** | non exclu (réglage Google, hors code) |
| 6 | Responsables éditoriaux et relecteurs métier | Direction / experts | **À désigner** | aucun auteur publié tant que `config/experts.php` est vide |
| 7 | Responsable du tableau de bord SEO/GEO/prospects | Marketing / digital | **À désigner** | modèle : `tableau-de-bord.md` |
| 8 | Événements de conversion et consentement avant pixels | Marketing / informatique / juridique | **À valider** | aucun traceur chargé tant que `GA4_MEASUREMENT_ID` / `META_PIXEL_ID` sont vides et sans consentement |
| 9 | Profils sociaux officiels (sameAs) | Communication | **À fournir** | aucun `sameAs` publié (`config/seo.php`) |
| 10 | Validation des affirmations commerciales et témoignages | Direction | **À valider** | voir `affirmations-a-valider.md` |

## Robots IA — rappel (§5)
- **Recherche / citation** (ouverts par défaut, ils font apparaître le site avec un lien) : Googlebot, Bingbot,
  OAI-SearchBot (ChatGPT Search), PerplexityBot, Claude-SearchBot, Claude-User.
- **Entraînement / usages IA hors recherche** (décision n° 4) : GPTBot, ClaudeBot, Google-Extended, CCBot.
  Les bloquer n'empêche **pas** d'apparaître dans ChatGPT Search, Perplexity, Claude ou Google AI Overviews.
- Pour basculer : `DCK_AI_TRAINING=disallow` dans `.env`, puis `php artisan config:clear`.
