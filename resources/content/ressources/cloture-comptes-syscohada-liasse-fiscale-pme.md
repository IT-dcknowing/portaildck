---
titre: "Clôture des comptes SYSCOHADA révisé : préparer la liasse fiscale d’une PME ivoirienne"
slug: cloture-comptes-syscohada-liasse-fiscale-pme
resume: "Une PME ivoirienne arrête ses états financiers au 31 décembre et dépose sa liasse fiscale auprès de la DGI. Voici les états obligatoires du Système Normal, un exemple chiffré de dépréciation de créance client et le calendrier de contrôles qui évite la précipitation de fin d’année."
axe: comptabilite-ohada
categorie: "Comptabilité & SYSCOHADA révisé"
auteur: dc-knowing
publie_le: 2026-11-30
mis_a_jour: 2026-11-30
derniere_verification: 2026-11-30
prochaine_revision: 2027-03-31
statut: publie
sources:
  - intitule: "Acte uniforme OHADA relatif au droit comptable et à l’information financière (SYSCOHADA révisé)"
    autorite: "OHADA"
    reference: "États financiers annuels, comptabilité en partie double"
    url: "https://www.ohada.com/actualite/3349/publication-du-nouvel-acte-uniforme-relatif-au-droit-comptable-et-a-linformation-financiere-audcif.html"
  - intitule: "Code général des impôts 2026"
    autorite: "Direction Générale des Impôts (Côte d’Ivoire)"
    reference: "Article 35"
a_retenir:
  - "Les états financiers annuels sont arrêtés au 31 décembre ; en Système Normal ils comprennent le bilan, le compte de résultat, le tableau des flux de trésorerie et les notes annexes."
  - "Les flux juridiques (facture reçue) et les flux financiers (paiement) s’enregistrent séparément, en partie double."
  - "Un client à risque se reclasse d’abord en « client douteux » (compte 416), puis la dépréciation est constatée sur la base hors taxes."
  - "Un pointage mensuel du compte 52 face aux relevés bancaires évite l’accumulation d’écarts à la clôture."
faq:
  - question: "Quels états financiers faut-il produire en Système Normal ?"
    reponse: "Le bilan, le compte de résultat (avec les soldes intermédiaires de gestion), le tableau des flux de trésorerie (TFT) et les notes annexes qui expliquent notamment les méthodes d’évaluation des stocks et des dépréciations."
  - question: "Pourquoi dépréciation sur le montant hors taxes ?"
    reponse: "La dépréciation, comptable comme fiscale, se calcule sur la base hors taxes (HT) : dans l’exemple, 2 118 644 FCFA pour une créance de 2 500 000 FCFA TTC avec une TVA à 18 %."
  - question: "Quand faire le rapprochement bancaire ?"
    reponse: "Chaque mois, et non en décembre : un pointage régulier du compte 52 face aux relevés neutralise au fur et à mesure les agios et virements non identifiés."
liens:
  - libelle: "Centre de Gestion Agréé DC-KNOWING (CGA)"
    route: "services.cga"
  - libelle: "Compta Flow, logiciel de comptabilité de La Suite Flow"
    url: "/#digital"
  - libelle: "SMT ou Système Normal : quel référentiel appliquer ?"
    url: "/ressources/smt-ou-systeme-normal-quel-referentiel-comptable"
  - libelle: "Rapprochement bancaire et OCR des factures"
    url: "/ressources/rapprochement-bancaire-ocr-factures-compta-flow"
---

## Pourquoi la clôture est un moment à risque

Chaque début d'année, la clôture de l'exercice met les PME ivoiriennes sous tension : factures d'achat égarées, écarts de rapprochement bancaire accumulés sur douze mois, plan de comptes du SYSCOHADA révisé mal maîtrisé. La liasse fiscale est alors établie dans la précipitation, ce qui expose à un rejet des comptes par la Direction Générale des Impôts (DGI) et à des redressements sur des charges non justifiées.

## Ce que prévoit le cadre OHADA

Selon l'Acte uniforme OHADA relatif au droit comptable et à l'information financière, toute entité établie en Côte d'Ivoire arrête ses états financiers annuels au 31 décembre. Le SYSCOHADA révisé impose une comptabilité en partie double qui sépare :

- les **flux juridiques** : à la réception d'une facture d'achat, débit d'un compte de charge (classe 6) et crédit d'un compte de tiers (classe 4) ;
- les **flux financiers** : au paiement, débit du compte de tiers (classe 4) et crédit d'un compte de trésorerie (classe 5).

### Les états financiers du Système Normal

| État | Contenu |
| --- | --- |
| Bilan | Actif et passif, après amortissements et dépréciations |
| Compte de résultat | Soldes intermédiaires de gestion, de la marge commerciale au résultat net |
| Tableau des flux de trésorerie (TFT) | Origine et emploi des ressources : activités d'exploitation, d'investissement et de financement |
| Notes annexes | Méthodes d'évaluation des stocks et des dépréciations, informations complémentaires |

## Exemple chiffré : dépréciation d'une créance douteuse

Au 31 décembre 2026, une PME commerciale détient une créance de 2 500 000 FCFA TTC sur un client présentant un risque important d'impayé.

**1. Reclassement du client ordinaire en client douteux**

| Compte | Débit (FCFA) | Crédit (FCFA) |
| --- | ---: | ---: |
| 4161 Clients douteux | 2 500 000 | |
| 4111 Clients ordinaires | | 2 500 000 |

**2. Constat de la dépréciation sur la base hors taxes** (TVA à 18 % : HT = 2 500 000 ÷ 1,18 = 2 118 644 FCFA ; dépréciation de 50 % = 1 059 322 FCFA)

| Compte | Débit (FCFA) | Crédit (FCFA) |
| --- | ---: | ---: |
| 6594 Dotations aux dépréciations sur créances | 1 059 322 | |
| 4911 Dépréciations des risques sur clients | | 1 059 322 |

Comptes utilisés : 4161 (clients douteux), 4911 (dépréciations des comptes clients) et 6594 (dotations aux dépréciations sur créances). *Les sociétés et noms cités sont des exemples fictifs utilisés à des fins pédagogiques.*

## Ce que l'automatisation peut apporter

Compta Flow numérise les factures d'achat par reconnaissance optique de caractères (OCR), avec un taux de lecture de 95 %, en extrait les montants HT, TVA et TTC et propose les écritures correspondantes. Il importe jusqu'à 1 000 factures par heure et édite la balance, le Grand Livre et un projet de bilan SYSCOHADA.

## Le conseil du praticien

Ne reportez jamais le rapprochement bancaire à décembre : pointez chaque mois le compte 52 face aux relevés bancaires pour neutraliser agios et virements non identifiés au fur et à mesure.

## Limites

Cet article présente le cas d'une PME en Système Normal. Le référentiel applicable dépend du régime fiscal et du chiffre d'affaires de l'entreprise : voir l'article sur le choix entre SMT et Système Normal.
