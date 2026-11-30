---
titre: "Protection des données financières et RH (loi 2013-450) : IA publique, IA locale et souveraineté"
slug: protection-donnees-financieres-rh-ia-locale
resume: "Coller un bulletin de paie ou un fichier client dans une IA publique expose l’entreprise. Ce que prévoit la loi ivoirienne de 2013 sur la protection des données, et l’architecture hybride de DC-KNOWING AI (IA locale pour les données sensibles)."
axe: facturation-digitalisation
categorie: "Facturation, normalisation & digitalisation"
auteur: dc-knowing
publie_le: 2026-11-30
mis_a_jour: 2026-11-30
derniere_verification: 2026-11-30
prochaine_revision: 2027-03-31
statut: publie
sources:
  - intitule: "Loi n° 2013-450 du 19 juin 2013 relative à la protection des données à caractère personnel"
    autorite: "République de Côte d’Ivoire"
    reference: "Consentement, finalité, article 26 (transferts de données), article 51 (sanctions)"
    url: "https://www.unodc.org/res/cld/document/civ/loi-no-2013-450-relative-a-la-protection-des-donnees-a-caractere-personnel_html/06192013_loi_donne_es_personnelles.pdf"
  - intitule: "Décisions et recommandations sur la protection des données personnelles"
    autorite: "ARTCI (Autorité de régulation des télécommunications)"
    reference: "Transferts de données hors de Côte d’Ivoire"
a_retenir:
  - "Ne jamais coller un bulletin de paie, une liste de salariés ou un état financier dans une IA publique en ligne."
  - "La loi n° 2013-450 encadre le consentement, la finalité et le transfert de données personnelles hors de Côte d’Ivoire."
  - "Le transfert de données hors de Côte d’Ivoire exige l’autorisation écrite préalable de l’ARTCI (art. 26)."
  - "Les données réglementaires publiques peuvent être traitées dans le cloud ; les données RH et financières confidentielles relèvent d’un traitement local."
faq:
  - question: "Peut-on utiliser ChatGPT ou Claude avec des fichiers de paie ?"
    reponse: "Non, pas avec des données personnelles de salariés (NNI, matricule CNPS, salaires) saisies dans un service public gratuit : cela expose l’entreprise à des fuites de données et à des sanctions. Utilisez une solution qui traite les données localement."
  - question: "Peut-on transférer des données personnelles à l’étranger ?"
    reponse: "Non, sauf autorisation écrite préalable de l’ARTCI (art. 26 de la loi n° 2013-450). Les manquements sont sanctionnés financièrement (art. 51)."
liens:
  - libelle: "La Suite Flow : présentation des logiciels"
    url: "/#digital"
  - libelle: "RH Flow, logiciel de paie et de ressources humaines"
    url: "https://rhflow.dc-knowing.com/"
  - libelle: "Calcul de la paie en Côte d’Ivoire"
    url: "/ressources/calcul-paie-cote-d-ivoire-its-cnps"
---

## Le risque : l'IA publique et les données sensibles

Avec l'essor de l'intelligence artificielle générative, des comptables et des collaborateurs copient-collent des fichiers de paie, des listes de salariés (avec numéro national d'identification et matricules CNPS) ou des états financiers confidentiels dans des services publics gratuits en ligne. Cette pratique expose l'entreprise à des fuites de données et à des sanctions sous le contrôle de l'ARTCI.

## Ce que prévoit la loi n° 2013-450

La loi du 19 juin 2013 relative à la protection des données à caractère personnel encadre le traitement des données sensibles :

- **consentement et finalité** : les données des salariés et des clients ne peuvent être traitées ni transmises à des tiers sans déclaration préalable et consentement ;
- **transferts hors de Côte d'Ivoire** : interdits sans l'autorisation écrite préalable de l'ARTCI (art. 26) ;
- **sanctions** : des sanctions financières sont prévues à l'article 51.

## L'approche hybride de DC-KNOWING AI

| Type de données | Traitement décrit |
| --- | --- |
| Données réglementaires publiques (CGI, SYSCOHADA, Code du travail) | Recherche documentaire (RAG) sur un cloud sécurisé |
| Données RH et financières confidentielles (salaires, bilans de PME) | Modèles de langage locaux, hors connexion |

## Application dans La Suite Flow

- **Étanchéité entre clients** : chaque entreprise dispose de données isolées par identifiant d'entreprise (`company_id`) ;
- **Paie confidentielle** : le calcul des paies et la simulation de coûts salariaux dans RH Flow s'effectuent sans envoi à des moteurs d'IA externes ;
- **Analyse locale** : les IA locales hors ligne analysent les documents sensibles sur le réseau de l'entreprise, sans connexion Internet externe.

## Le conseil du praticien

Sensibilisez vos équipes finance et RH : il est interdit de coller un bulletin de paie ou un fichier client dans une IA publique. Exigez des solutions qui traitent vos données localement.
