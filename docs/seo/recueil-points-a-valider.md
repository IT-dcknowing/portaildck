# Recueil d'articles piliers : points à valider avant publication

Les 18 articles du recueil « Expertise Comptable, Fiscalité, RH & Digitalisation PME » sont intégrés dans
`resources/content/ressources/` (un fichier par article, statut `a_verifier`). Ils sont **lisibles en local avec un
bandeau « non publié »** et répondent 404 en production tant que la procédure ci-dessous n'est pas terminée.
C'est voulu : le cahier des charges éditorial (§5) interdit de publier un contenu fiscal, social ou juridique dont les
affirmations, calculs et promesses produit n'ont pas été validés.

## Ce qui a été fait

- Les textes du recueil sont repris fidèlement, restructurés au gabarit du portail (réponse en tête, sections
  `##`, tableaux, exemples chiffrés, « À retenir », FAQ, sources, liens contextuels et articles liés).
- Les mentions « Certifié conforme par : le Directeur Général » ne sont **pas** reprises (cahier §5.2) : elles ne
  peuvent apparaître qu'avec une validation réelle. Le relecteur est déclaré (`directeur-general`) mais reste à nommer.
- Les affirmations chiffrées sans source ont été retirées ou signalées (voir ci-dessous).
- Six axes (piliers) : `comptabilite-ohada`, `fiscalite`, `paie-rh`, `facturation-digitalisation`, `juridique`,
  `pilotage-financement` (`config/ressources.php`).
- Chaque passage à confirmer porte la marque **`[À valider]`** dans le texte. `php artisan ressources:registre` compte
  ces marques par article et les signale comme alertes.

## Procédure pour publier un article

1. **Auteur** : tous les articles sont signés `dc-knowing` (le cabinet, pas d'équipe distincte). Dans
   `config/experts.php`, rédiger sa `biographie` réelle (activité, agréments en vigueur, création) : l'auteur n'est
   publié qu'avec nom, fonction et biographie. N'inscrire aucune information non vérifiable.
2. **Relecteur** : renseigner `directeur-general` (nom réel, fonction, qualifications vérifiables) **avec son accord**,
   ou le remplacer par la personne qui relit réellement l'article.
3. **Sources** : pour chaque entrée `sources`, ajouter l'URL du texte officiel (Journal officiel, DGI, CNPS, OHADA,
   ARTCI…) et `consulte_le`. Vérifier numéro, date et article cités.
4. **Points `[À valider]`** : lever chaque marque (corriger le texte ou le retirer), puis supprimer la marque.
5. **Calculs** : refaire de façon indépendante les exemples en FCFA (déjà recontrôlés arithmétiquement ; le fond
   fiscal reste à valider).
6. **Produit** : le responsable produit confirme que chaque fonction décrite existe en production.
7. Renseigner `derniere_verification`, passer `statut: publie`, vérifier `php artisan ressources:registre` (aucune
   alerte), puis lancer `php artisan seo:indexnow`.

## Incohérences et risques relevés dans le recueil

| Article | Point | Action |
|---|---|---|
| 2.1 TEE / RME | Réduction de **50 %** de la TEE pour les adhérents CGA (art. 80), alors que la page CGA du portail affiche un abattement de **40 %** | Rapprocher du texte fiscal et corriger l'un des deux |
| 3.1 Paie | « Plafond de 2 700 000 FCFA = 45 fois le SMIG » : 2 700 000 ÷ 45 = 60 000 FCFA, soit un SMIG différent de celui en vigueur ; incohérence à lever | Vérifier le plafond CNPS et le SMIG |
| 3.1 Paie | Dernière tranche de l'ITS « 800 001 à 2 103 185 et plus » : borne supérieure et tranches éventuellement supérieures à 24 % non confirmées ; assiette de l'ITS (brut ou après cotisations) à confirmer | Vérifier le barème 2026 (art. 119 bis) |
| 3.1 Paie | Nombre de parts par situation familiale et montants de la RICF (art. 120) | Confirmer sur le texte |
| 1.2 SMT / Système Normal | Seuils des régimes TCE / TEE / RME en TTC et seuils du SMT fixés par l'OHADA à rapprocher ; RME « SMT avec option Système Normal » | Confirmer sur CGI 2026 et Acte uniforme |
| 1.1 Clôture | Numéros de comptes 6593 / 4911 / 4161 ; dépréciation sur base HT et traitement fiscal | Faire valider par l'expert-comptable |
| 2.3 Calendrier | Numérotation cassée du recueil (sections 3 → 4 → 8) ; pénalités « 10 % + 1 % par mois » ; échéances 10 / 15 / 20 | Confirmer chaque date et taux |
| 4.1 FNE | Format de l'IDU (14 caractères), amende de 100 % et fermeture administrative (art. 168 LPF) | Confirmer sur le texte DGI |
| 4.3 Données | « Transfert interdit hors de Côte d'Ivoire sans autorisation » et sanctions « art. 51 » : formulation sans doute trop absolue | Confirmer sur la loi n° 2013-450 |
| 5.2 Contrats | Le recueil cite un « Code du travail 2023 » alors que la loi indiquée est la loi n° 2015-532 ; articles 14.3, 16.1, 16.5 | Confirmer références et millésime |
| 5.3 Bénéficiaires effectifs | Seuil de 25 %, amende de 1 000 000 FCFA, durée de 10 ans | Confirmer sur CGI / LPF |
| 6.1 DAF | « Plus de 80 % des demandes de crédit rejetées » : **non repris**, aucune source ; salaire d'un DAF de 1,5 à 3 millions FCFA | Publier seulement avec source |
| 6.2 CHECK-UP 360 | Scores sur 100 : méthode de calcul non décrite ; lien avec la page événement | Documenter la méthode |
| 6.3 Task Flow | « Visibilité 100 % », « −40 % de retards » : **non repris**, aucune mesure | Publier seulement avec mesure |

## Promesses produit à confirmer (cahier §5 : statut « À vérifier – produit »)

| Article | Promesse du recueil | Statut dans l'article |
|---|---|---|
| 1.1, 1.3 | OCR : génération « à 95 % » des écritures, 1 000 factures/heure, 25 h → 45 min, 3 jours → 45 min | Présentée comme objectif du cabinet, chiffres à documenter |
| 2.1, 2.3, 5.1 | Legal Flow : rappels WhatsApp J-7 / J-3, calendrier à 4 fractions, échéancier OHADA | Formulée « selon le cabinet » |
| 2.1 | CGA Connect : génération de l'attestation d'adhésion | Idem |
| 2.2 | Compta Flow : affectation TVA des carburants, alerte espèces > 250 000 FCFA | Idem |
| 3.1 à 3.3 | RH Flow : bulletins, DISA, états 301, CNPS e-Cotisations, GP Flow (QR Code, GPS) | Idem |
| 4.1 | Sell Flow : interconnexion native avec l'API FNE de la DGI, file d'attente hors ligne | Idem ; **le statut de l'interconnexion avec la DGI doit être confirmé** |
| 4.2 | Flux automatiques Sell Flow / RH Flow → Compta Flow → Legal Flow | Idem |
| 4.3 | IA locale hors ligne, étanchéité multi-clients, RAG cloud | Idem, preuve technique à fournir |
| 5.3 | Horodatage cryptographique, export FEC, sauvegarde 10 ans | Idem, preuve technique à fournir |
| 6.3 | Task Flow : création automatique de tâches, rapport hebdomadaire | Idem |

Les formulations absolues du recueil (« 100 % », « zéro erreur », « garantit ») ont été adoucies.

## Exemples à qualifier

Les cas IVOIRE DISTRIBUTION, KOUASSI & FRÈRES SARL et M. KOFFI sont des **exemples** : confirmer qu'ils sont
fictifs ou illustratifs, et l'indiquer, ou obtenir l'accord des entreprises concernées s'ils sont réels.

## Hors périmètre de cette livraison

- Pages piliers dédiées `/ressources/{pilier}` et hub `/expertises/` du cahier : les six axes sont servis par la
  page `/ressources` (ancres `#axe`) ; des pages d'introduction rédigées pour chaque pilier restent à écrire.
- Pages produit Suite Flow, URL de sources officielles, profils d'experts publics : dépendent d'informations que
  seule la direction peut fournir.
