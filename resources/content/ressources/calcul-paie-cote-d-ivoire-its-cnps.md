---
titre: "Calcul de la paie en Côte d’Ivoire : barème ITS, cotisations CNPS et charges de famille"
slug: calcul-paie-cote-d-ivoire-its-cnps
resume: "Barème progressif de l’ITS, réduction d’impôt pour charges de famille, cotisations CNPS et CMU : méthode de calcul d’un bulletin de paie ivoirien avec un exemple complet chiffré, à faire valider avant publication."
axe: paie-rh
categorie: "RH, paie & sécurité sociale"
auteur: pole-audit-social-paie
relecteur: directeur-general
publie_le: 2026-11-27
mis_a_jour: 2026-11-27
# derniere_verification : à renseigner par le relecteur une fois les sources et calculs contrôlés
prochaine_revision: 2026-12-15
statut: a_verifier   # passer à « publie » uniquement après la procédure de docs/seo/recueil-points-a-valider.md
sources:
  - intitule: "Code général des impôts 2026"
    autorite: "Direction Générale des Impôts (Côte d’Ivoire)"
    reference: "Articles 118 à 120 (ITS et réduction pour charges de famille)"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
  - intitule: "Code de prévoyance sociale"
    autorite: "CNPS (Côte d’Ivoire)"
    reference: "Cotisations de retraite, prestations familiales, accidents du travail"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
  - intitule: "Code du travail"
    autorite: "République de Côte d’Ivoire"
    reference: "Bulletin de paie"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
a_retenir:
  - "L’ITS (impôt sur les traitements et salaires) se calcule par tranches progressives, puis se réduit selon les parts familiales."
  - "La cotisation CNPS de retraite est de 6,3 % pour le salarié et 7,7 % pour l’employeur, sur une assiette plafonnée."
  - "Les pièces justifiant les charges de famille doivent figurer au dossier du personnel."
  - "Le barème, le plafond et les montants de réduction cités dans cet article sont à confirmer sur les textes 2026 avant publication."
faq:
  - question: "Comment se calcule l’ITS ?"
    reponse: "Par tranches mensuelles progressives appliquées à l’assiette imposable, puis on déduit la réduction d’impôt pour charges de famille selon le nombre de parts. Barème 2026 à confirmer. [À valider]"
  - question: "Quelles pièces conserver pour les charges de famille ?"
    reponse: "L’acte de mariage et les actes de naissance des enfants, conservés dans le dossier du personnel : sans pièce, la réduction appliquée peut être remise en cause lors d’un contrôle."
liens:
  - libelle: "RH Flow, logiciel de paie et de ressources humaines"
    url: "https://rhflow.dc-knowing.com/"
  - libelle: "Avantages en nature et primes : assiettes CNPS et ITS"
    url: "/ressources/avantages-en-nature-primes-assiette-cnps-its"
  - libelle: "Contrats de travail : mentions et clauses"
    url: "/ressources/contrats-de-travail-cdd-cdi-periode-essai"
  - libelle: "Formations du cabinet"
    route: "services.formation"
---

## Pourquoi la paie sous Excel est risquée

Calculer un bulletin sous Excel en Côte d'Ivoire est une source constante d'erreurs : mauvaise application du barème progressif de l'ITS, oubli de la réduction d'impôt pour charges de famille (RICF), erreurs sur l'assiette des cotisations CNPS. Elles provoquent le mécontentement des salariés et des redressements sociaux.

## Le barème progressif de l'ITS (art. 119 bis CGI)

| Tranche mensuelle | Taux |
| --- | ---: |
| de 0 à 75 000 FCFA | 0 % |
| de 75 001 à 240 000 FCFA | 16 % |
| de 240 001 à 800 000 FCFA | 21 % |
| au-delà de 800 000 FCFA | 24 % |

*Le recueil mentionne une dernière tranche « de 800 001 à 2 103 185 FCFA et plus » ; la borne supérieure et l'existence de tranches plus élevées sont à vérifier sur le barème officiel.* [À valider]

## La réduction d'impôt pour charges de famille (art. 120 CGI)

| Parts | Situation | Réduction mensuelle |
| --- | --- | ---: |
| 1 | Célibataire | 0 FCFA |
| 2 | Marié sans enfant ou célibataire avec 1 enfant | 11 000 FCFA |
| 3 | Marié avec 2 enfants | 22 000 FCFA |
| 4 | Marié avec 4 enfants | 33 000 FCFA |

*Le nombre de parts pour chaque situation et les montants sont à confirmer sur le texte.* [À valider]

## Cotisations CNPS et CMU

- **Retraite, part salariale** : 6,3 % de l'assiette brute, plafonnée à 2 700 000 FCFA par mois ;
- **Retraite, part patronale** : 7,7 % ;
- **Part patronale accidents du travail** : de 2 % à 5 % selon le risque sectoriel ; **prestations familiales** : 5,75 % ;
- **CMU** : prélèvement de 1 000 FCFA par personne.

*Le recueil indique que le plafond de 2 700 000 FCFA correspond à « 45 fois le SMIG » ; ce rapport est à recontrôler avec le SMIG en vigueur.* [À valider]

## Exemple complet : M. KOFFI, 3 parts

Salaire brut imposable : 2 103 185 FCFA (marié, 2 enfants).

**Cotisation CNPS salariale** : 2 103 185 × 6,3 % = 132 501 FCFA (assiette inférieure au plafond).

**ITS brut par tranches**

| Tranche | Base | Taux | ITS |
| --- | ---: | ---: | ---: |
| 0 à 75 000 | 75 000 | 0 % | 0 |
| 75 001 à 240 000 | 165 000 | 16 % | 26 400 |
| 240 001 à 800 000 | 560 000 | 21 % | 117 600 |
| 800 001 à 2 103 185 | 1 303 185 | 24 % | 312 764 |
| **ITS brut** | | | **456 764** |

**Réduction pour 3 parts** : 22 000 FCFA, soit un **ITS net de 434 764 FCFA**.

**Décompte du bulletin**

| Élément | Montant (FCFA) |
| --- | ---: |
| Salaire brut imposable | 2 103 185 |
| Retenue CNPS salariale (6,3 %) | − 132 501 |
| Retenue ITS net | − 434 764 |
| Retenue CMU | − 1 000 |
| **Total des retenues salariales** | **568 265** |
| **Net à payer** | **1 534 920** |

Les calculs arithmétiques de cet exemple ont été recontrôlés (retenues : 132 501 + 434 764 + 1 000 = 568 265 ; net : 2 103 185 − 568 265 = 1 534 920). L'assiette de l'ITS et l'ordre des déductions restent à valider par le relecteur. [À valider]

## Outil de paie

Selon le cabinet, RH Flow édite les bulletins, calcule l'ITS, les cotisations CNPS et les parts familiales, génère les fichiers de virement groupé et prépare la DISA (déclaration individuelle des salaires) et les états 301. [À valider]

## Le conseil du praticien

Vérifiez les pièces justificatives des charges de famille (acte de mariage, actes de naissance) dans le dossier du personnel. En cas de contrôle de la DGI, l'absence de pièce entraîne le rappel de l'impôt sur la réduction appliquée.
