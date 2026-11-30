# Recueil d'articles piliers : journal de validation (30 novembre 2026)

Les 18 articles du recueil sont publiés (`statut: publie`) dans `resources/content/ressources/`. Ils intègrent le
cahier de validation fourni par la direction du cabinet (points fiscaux, sociaux et juridiques, chiffres de marché,
promesses logicielles confirmées par les développeurs, mentions à appliquer).

## Règles appliquées

- Auteur unique : « Rédigé par le Pôle Conseil — DC-KNOWING CGA » (`config/experts.php`, entrée `dc-knowing`,
  balisage Organization). Aucune validation nominative, pas de relecteur affiché.
- Chiffres d'études (rejet des crédits, salaire d'un DAF) : « Selon les constats de terrain et analyses du cabinet
  DC-KNOWING CGA ».
- Les cas pratiques portent la mention « Les sociétés et noms cités sont des exemples fictifs utilisés à des fins
  pédagogiques ».
- Aucune mention « MBPE » dans les articles ni sur le site ; l'agrément CGA est cité « n° 296 ». La page CGA et l'accueil affichent la réduction de 50 % de la TEE.
- Bannière et lien d'événement (portes ouvertes) du site : inchangés.

## Écarts avec le cahier de validation (à confirmer par la direction)

| Point | Cahier de validation | Article publié | Pourquoi |
|---|---|---|---|
| SMIG et plafond CNPS retraite | SMIG 60 000 FCFA (décret 2013-791) ; plafond 2 700 000 FCFA | SMIG 75 000 FCFA ; plafond 3 375 000 FCFA (45 × SMIG) | Le SMIG est de 75 000 FCFA depuis le 1er janvier 2023 (décret 2022-986) ; la CNPS publie un plafond de 3 375 000 FCFA. Le cabinet garde la règle « 45 fois le SMIG ». |
| Code du travail | « Loi n° 2015-992 » | Loi n° 2015-532 du 20 juillet 2015, modifiée par l'ordonnance n° 2021-902 du 22 décembre 2021 | Le numéro 2015-532 est celui du Code du travail dans les bases juridiques consultées (FAOLEX, UNEP). |
| Barème de l'ITS | Non précisé | Six tranches : 0, 16, 21, 24 % jusqu'à 2 400 000 FCFA, puis 28 % jusqu'à 8 000 000 FCFA et 32 % au-delà | Le recueil s'arrêtait à 24 % ; plusieurs sources secondaires donnent six tranches. **Source primaire (CGI, art. 119 bis) non consultée.** |
| Réduction pour charges de famille | Non précisé | 5 500 FCFA par demi-part, plafond 5 parts | Cohérent avec les montants du recueil (2 parts : 11 000 ; 3 parts : 22 000 ; 4 parts : 33 000). Le cas « célibataire avec 1 enfant = 2 parts » est retiré. |
| TVA sur le gasoil | « Calcul de la TVA déductible sur gasoil (95 %) » | Article 2.2 : non-déductibilité du carburant (art. 372), sans mention du 95 % | Contradiction apparente avec l'exclusion du carburant ; à trancher. |
| Annexe fiscale 2026 | « Annexe fiscale 2026 » | « … à la loi de finances n° 2025-987 du 19 décembre 2025 » | Intitulé précisé d'après des sources secondaires. |
| Échéances mensuelles | 10 (grandes entreprises), 15 (moyennes), 20 (autres) | Idem | Remplace le classement par secteur d'activité du recueil. |
| Amendes FNE | 10 000 / 30 000 / 50 000 FCFA (LPF art. 168) | Idem | Montants repris tels quels ; **non retrouvés dans les sources publiques consultées.** |

## Sources

Les articles citent les textes (références, autorités). Des liens sont ajoutés pour la loi n° 2013-450 (UNODC), le
Code du travail (FAOLEX) et l'Acte uniforme sur le droit comptable (ohada.com). **Ces pages n'ont pas pu être ouvertes
depuis l'environnement de travail** (domaines non autorisés) : les liens viennent des résultats de recherche et n'ont
pas de date de consultation. Le Code général des impôts 2026 et le livre de procédures fiscales n'ont pas été
retrouvés en ligne : leurs références restent sans lien.

## Points conservés tels que dans le recueil (non couverts par le cahier de validation)

Plafonds de déductibilité de l'IBIC (assistance technique, intérêts d'associés), nouveautés de l'Annexe fiscale 2026
(startups, traduction, emballages, TVA sur l'affacturage), durées de période d'essai, indemnités des journaliers,
procédure d'AGO, scores du CHECK-UP 360, fonctionnement de Task Flow et d'ATS/Task Flow hors points confirmés. Les
statistiques sans source (« visibilité à 100 % », « −40 % de retards ») sont **retirées**.

## Mise en ligne

- Les articles sont visibles dès le déploiement de la branche en production.
- `php artisan seo:indexnow` se lance **en production, après déploiement** (clé `INDEXNOW_KEY` configurée) ; il n'a pas
  été exécuté depuis l'environnement de développement.
- Mettre à jour `lastmod` des pages concernées dans `config/seo.php` si leur contenu change.
