---
titre: "La « saisie unique » : de la caisse Sell Flow à la comptabilité, sans double saisie"
slug: une-seule-saisie-sell-flow-comptabilite
resume: "Dans une PME, la vente est souvent saisie trois fois : en caisse, dans Excel puis chez le comptable. Le principe de saisie unique à la source, l’écriture comptable générée pour une vente de 118 000 FCFA TTC et ses bénéfices, avec les points produit à valider."
axe: facturation-digitalisation
categorie: "Facturation, normalisation & digitalisation"
auteur: pole-architecture-logicielle
relecteur: directeur-general
publie_le: 2026-11-27
mis_a_jour: 2026-11-27
# derniere_verification : à renseigner par le relecteur une fois les sources et calculs contrôlés
prochaine_revision: 2026-12-15
statut: a_verifier   # passer à « publie » uniquement après la procédure de docs/seo/recueil-points-a-valider.md
sources:
  - intitule: "Acte uniforme OHADA relatif au droit comptable et à l’information financière (SYSCOHADA révisé)"
    autorite: "OHADA"
    reference: "Piste d’audit et intégrité des écritures"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
a_retenir:
  - "Une opération n’est enregistrée qu’une fois, dans l’application où elle se produit, puis alimente automatiquement les autres."
  - "Une vente de 118 000 FCFA TTC se traduit par trois lignes d’écriture : encaissement, vente HT et TVA collectée."
  - "La piste d’audit relie l’écriture comptable à la facture d’origine."
  - "Le fonctionnement de ces flux dans La Suite Flow est à confirmer par le responsable produit avant publication."
faq:
  - question: "Qu’est-ce que la double saisie ?"
    reponse: "C’est le fait d’enregistrer une même vente plusieurs fois : au logiciel de caisse, dans un fichier Excel d’encaissements, puis chez le cabinet comptable. Elle génère des erreurs de report et des retards."
  - question: "Comment une vente se traduit-elle en comptabilité ?"
    reponse: "Pour 118 000 FCFA TTC dont 18 000 FCFA de TVA : débit de la caisse (ou du client) de 118 000 ; crédit des ventes de marchandises de 100 000 ; crédit de la TVA facturée de 18 000."
liens:
  - libelle: "Sell Flow, caisse et facturation de La Suite Flow"
    url: "/#digital"
  - libelle: "Compta Flow, logiciel de comptabilité de La Suite Flow"
    url: "/#digital"
  - libelle: "Facture normalisée électronique (FNE)"
    url: "/ressources/facture-normalisee-electronique-fne-dgi"
  - libelle: "Pilotage des tâches avec Task Flow"
    url: "/ressources/task-flow-pilotage-taches-delais"
---

## La triple saisie, source d'erreurs

Dans une PME classique, le service commercial enregistre les ventes dans un logiciel de caisse, le gérant tient un fichier Excel des encaissements et le cabinet comptable ressaisit toutes les factures en fin de mois. Cette triple saisie produit des erreurs de report, des écarts de caisse inexplicables et un suivi du chiffre d'affaires en retard.

## Le principe : une saisie, à la source

La philosophie décrite par DC-KNOWING pour La Suite Flow : **une opération n'est enregistrée qu'une fois, dans l'application métier où elle se produit, puis se déverse automatiquement dans le reste de la gestion.**

| Application source | Destination | Écritures |
| --- | --- | --- |
| Sell Flow (vente en caisse, FNE) | Compta Flow | Classes 70, 443 et 411 |
| RH Flow (validation des paies) | Compta Flow | Classes 66, 431 et 421 |
| Compta Flow (grand livre, bilan) | Legal Flow | Échéancier fiscal |

*Ce schéma décrit l'architecture annoncée de La Suite Flow ; chaque flux est à confirmer comme disponible en production.* [À valider]

## Démonstration comptable

Un caissier valide une vente de 118 000 FCFA TTC (dont 18 000 FCFA de TVA) sur l'interface POS.

1. **Action commerciale** : impression du ticket FNE avec QR Code.
2. **Écriture générée dans Compta Flow** :

| Compte | Débit (FCFA) | Crédit (FCFA) |
| --- | ---: | ---: |
| 5711 Caisse (ou 4111 Client) | 118 000 | |
| 7011 Ventes de marchandises | | 100 000 |
| 4431 État, TVA facturée | | 18 000 |

3. **Effets décrits** : le solde de caisse est actualisé, le stock est décrémenté en temps réel, la TVA collectée alimente le projet de déclaration e-Impôts dans Legal Flow, sans ressaisie comptable.

## Bénéfices attendus pour la PME

- **Moins d'erreurs de saisie** : moins d'inversions de chiffres et d'omissions de factures ; l'objectif de suppression totale des erreurs annoncé dans le recueil n'est pas retenu sans preuve technique ;
- **Transparence** : compte d'exploitation et résultat actualisés au jour le jour sur Task Flow ;
- **Piste d'audit** : lors d'un contrôle fiscal, remontée de l'écriture comptable au bilan jusqu'à la facture FNE d'origine numérisée.

## Le conseil du praticien

Bannissez les cahiers de vente manuels en boutique : un outil connecté comme Sell Flow fait gagner du temps en comptabilité et limite les écarts de caisse.
