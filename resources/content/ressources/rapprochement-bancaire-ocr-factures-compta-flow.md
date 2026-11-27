---
titre: "Rapprochement bancaire et OCR des factures : réduire le temps de saisie avec Compta Flow"
slug: rapprochement-bancaire-ocr-factures-compta-flow
resume: "Le rapprochement bancaire manuel et la saisie des factures d’achat mobilisent plusieurs jours par mois. Cadre de conservation des pièces, comparatif avant/après et fonctions OCR de Compta Flow à valider."
axe: comptabilite-ohada
categorie: "Comptabilité & SYSCOHADA révisé"
auteur: pole-transformation-digitale
relecteur: directeur-general
publie_le: 2026-11-27
mis_a_jour: 2026-11-27
# derniere_verification : à renseigner par le relecteur une fois les sources et calculs contrôlés
prochaine_revision: 2026-12-15
statut: a_verifier   # passer à « publie » uniquement après la procédure de docs/seo/recueil-points-a-valider.md
sources:
  - intitule: "Code général des impôts 2026"
    autorite: "Direction Générale des Impôts (Côte d’Ivoire)"
    reference: "Article 440 (conservation des pièces justificatives)"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
  - intitule: "Acte uniforme OHADA relatif au droit comptable et à l’information financière (SYSCOHADA révisé)"
    autorite: "OHADA"
    reference: "Enregistrement des flux et pièces justificatives"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
a_retenir:
  - "Les pièces justificatives se conservent 10 ans, sur support physique ou dématérialisé sécurisé."
  - "Un document numérisé par OCR est recevable à condition que son intégrité soit garantie et qu’il soit rattaché à l’écriture comptable."
  - "Les gains de temps annoncés pour Compta Flow (saisie, rapprochement) sont des objectifs du cabinet, à documenter avant publication."
  - "Numériser les factures dès réception sécurise la déduction de TVA."
faq:
  - question: "Combien de temps faut-il conserver les factures d’achat ?"
    reponse: "Selon le recueil, l’article 440 du CGI prévoit 10 ans, sous forme physique ou dématérialisée sécurisée. Durée et article à confirmer sur le texte officiel. [À valider]"
  - question: "Une facture numérisée par OCR est-elle valable ?"
    reponse: "Oui, à condition que l’intégrité du document numérisé soit garantie et qu’il reste rattaché à l’écriture comptable correspondante."
liens:
  - libelle: "Compta Flow, logiciel de comptabilité de La Suite Flow"
    url: "/#digital"
  - libelle: "Clôture des comptes SYSCOHADA"
    url: "/ressources/cloture-comptes-syscohada-liasse-fiscale-pme"
  - libelle: "Une seule saisie : de la caisse à la comptabilité"
    url: "/ressources/une-seule-saisie-sell-flow-comptabilite"
---

## Le problème : saisir et pointer à la main

Dans une PME qui traite plusieurs centaines d'opérations par mois, le rapprochement bancaire manuel mobilise en moyenne plusieurs jours ouvrés chaque mois, selon l'expérience du cabinet. Le comptable vérifie chaque ligne du relevé face au journal de banque, cherche les agios non comptabilisés, puis saisit les factures d'achat une par une. Les tableaux de bord mensuels arrivent en retard.

## Ce qu'exigent les textes

Le SYSCOHADA révisé impose d'enregistrer tous les flux financiers et leurs pièces justificatives. L'article 440 du CGI prévoit la conservation des pièces d'achats et de ventes pendant 10 ans, sous forme physique ou dématérialisée sécurisée. La reconnaissance optique de caractères (OCR) est admise à condition que l'intégrité du document numérisé soit garantie et rattachée à l'écriture correspondante.

## Avant / après : ce que vise Compta Flow

| Étape | Méthode traditionnelle (manuelle / Excel) | Méthode visée avec Compta Flow |
| --- | --- | --- |
| Saisie de 500 factures fournisseurs | Environ 25 heures | Environ 45 minutes par scan OCR en masse |
| Rapprochement bancaire mensuel | Environ 3 jours de pointage | Environ 45 minutes avec l'assistant de pointage |
| TVA récupérable | Risque d'oubli du compte 445 | Affectation automatique selon le type de dépense |
| Recherche d'une pièce | Recherche physique dans des classeurs | Consultation du PDF rattaché au compte |

*Les durées de ce tableau proviennent du recueil du cabinet : méthode de mesure, volumes et conditions à documenter par le responsable produit avant publication.* [À valider]

## Fonctions décrites

- **Moteur OCR** : lecture du nom du fournisseur, du NCC (numéro de compte contribuable), de la date, du montant HT, de la TVA à 18 % et du TTC.
- **Écritures composites** : regroupement des montants par compte de charge (classe 6), équilibré avec le compte fournisseur (401) ou de trésorerie (52/57).
- **Assistant de rapprochement** : pointage du compte 52 à partir des fichiers Excel ou CSV fournis par les banques.

## Le conseil du praticien

Numérisez vos factures d'achat dès leur réception, sur le terrain ou au secrétariat. Les reçus thermiques s'effacent dans les tiroirs : l'image capturée par OCR conserve la preuve et sécurise votre déduction de TVA.
