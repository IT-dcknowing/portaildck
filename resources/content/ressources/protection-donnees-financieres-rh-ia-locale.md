---
titre: "Protection des données financières et RH (loi 2013-450) : IA publique, IA locale et souveraineté"
slug: protection-donnees-financieres-rh-ia-locale
resume: "Coller un bulletin de paie ou un fichier client dans une IA publique expose l’entreprise. Ce que prévoit la loi ivoirienne de 2013 sur la protection des données, et l’architecture hybride de DC-KNOWING AI (IA locale pour les données sensibles) à valider."
axe: facturation-digitalisation
categorie: "Facturation, normalisation & digitalisation"
auteur: pole-cybersecurite-donnees
relecteur: directeur-general
publie_le: 2026-11-27
mis_a_jour: 2026-11-27
# derniere_verification : à renseigner par le relecteur une fois les sources et calculs contrôlés
prochaine_revision: 2026-12-15
statut: a_verifier   # passer à « publie » uniquement après la procédure de docs/seo/recueil-points-a-valider.md
sources:
  - intitule: "Loi n° 2013-450 du 19 juin 2013 relative à la protection des données à caractère personnel"
    autorite: "République de Côte d’Ivoire"
    reference: "Consentement, finalité, transferts de données, sanctions"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
  - intitule: "Décisions et recommandations sur la protection des données personnelles"
    autorite: "ARTCI (Autorité de régulation des télécommunications)"
    reference: "Transferts de données hors de Côte d’Ivoire"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
a_retenir:
  - "Ne jamais coller un bulletin de paie, une liste de salariés ou un état financier dans une IA publique en ligne."
  - "La loi n° 2013-450 encadre le consentement, la finalité et le transfert de données personnelles hors de Côte d’Ivoire."
  - "Les données réglementaires publiques peuvent être traitées dans le cloud ; les données RH et financières confidentielles relèvent d’un traitement local."
  - "Les sanctions et conditions de transfert citées sont à confirmer sur les textes avant publication."
faq:
  - question: "Peut-on utiliser ChatGPT ou Claude avec des fichiers de paie ?"
    reponse: "Non, pas avec des données personnelles de salariés (NNI, matricule CNPS, salaires) saisies dans un service public gratuit : cela expose l’entreprise à des fuites de données et à des sanctions. Utilisez une solution qui traite les données localement."
  - question: "Peut-on transférer des données personnelles à l’étranger ?"
    reponse: "Le recueil cite une interdiction sans autorisation de l’ARTCI. Le régime exact (pays à protection adéquate, autorisation, déclaration) doit être confirmé sur la loi avant publication. [À valider]"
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
- **transferts hors de Côte d'Ivoire** : le recueil indique qu'ils sont interdits sans autorisation expresse de l'ARTCI ;
- **sanctions** : le recueil cite des amendes jusqu'à 10 000 000 FCFA, portées en cas de récidive à 5 % du chiffre d'affaires HT (plafond 500 000 000 FCFA), au titre de l'article 51.

*Régime des transferts, article et montants des sanctions : à confirmer sur le texte officiel avant publication.* [À valider]

## Une approche hybride annoncée par DC-KNOWING AI

| Type de données | Traitement décrit |
| --- | --- |
| Données réglementaires publiques (CGI, SYSCOHADA, Code du travail) | Recherche documentaire (RAG) sur un cloud sécurisé |
| Données RH et financières confidentielles (salaires, bilans de PME) | Modèles de langage locaux, hors connexion |

## Application dans La Suite Flow

- **Étanchéité entre clients** : chaque entreprise dispose d'une base de données isolée ;
- **Paie confidentielle** : le calcul des paies et la simulation de coûts salariaux dans RH Flow se feraient sans envoi à des moteurs d'IA externes ;
- **Analyse locale** : l'agent d'IA interne lirait les documents sensibles sur le réseau local, sans connexion Internet externe.

*Ces garanties techniques sont des déclarations du cabinet : le responsable produit et le responsable sécurité doivent en apporter la preuve avant publication.* [À valider]

## Le conseil du praticien

Sensibilisez vos équipes finance et RH : il est interdit de coller un bulletin de paie ou un fichier client dans une IA publique. Exigez des solutions qui traitent vos données localement.
