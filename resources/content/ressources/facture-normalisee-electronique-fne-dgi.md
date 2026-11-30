---
titre: "Facture normalisée électronique (FNE) : mentions obligatoires, QR Code et risques de contrôle"
slug: facture-normalisee-electronique-fne-dgi
resume: "La facture normalisée électronique de la DGI impose des mentions précises (NCC, IDU, numéro séquentiel, QR Code fiscal). Liste des mentions, fonctionnement de l’interconnexion et du mode déconnecté, sanctions citées et conseil sur le NCC client."
axe: facturation-digitalisation
categorie: "Facturation, normalisation & digitalisation"
auteur: dc-knowing
publie_le: 2026-11-30
mis_a_jour: 2026-11-30
derniere_verification: 2026-11-30
prochaine_revision: 2027-03-31
statut: publie
sources:
  - intitule: "Code général des impôts 2026"
    autorite: "Direction Générale des Impôts (Côte d’Ivoire)"
    reference: "Articles 144, 145 et 145 bis"
  - intitule: "Livre de procédures fiscales"
    autorite: "Direction Générale des Impôts (Côte d’Ivoire)"
    reference: "Articles 13 bis à 13 sexies et 168"
  - intitule: "Ordonnance n° 2015-182 (identifiant unique)"
    autorite: "République de Côte d’Ivoire"
    reference: "Identifiant unique (IDU) de 14 caractères alphanumériques"
a_retenir:
  - "Tout professionnel doit délivrer une facture normalisée électronique à chaque vente ou prestation (art. 144 CGI)."
  - "Une facture B2B doit porter le NCC du client, faute de quoi elle peut être rejetée et empêcher la déduction de TVA du client."
  - "La facture porte un QR Code fiscal et un numéro de normalisation délivrés par la DGI."
  - "En cas de coupure Internet, le logiciel doit mettre les factures en file d’attente et les réémettre au retour du réseau."
faq:
  - question: "Quelles mentions une facture normalisée doit-elle comporter ?"
    reponse: "L’identification de l’émetteur (raison sociale, adresse, NCC, IDU, régime, centre des impôts), celle du client (NCC pour les professionnels), le détail de la transaction (date et heure, numéro séquentiel, désignation, prix HT, TVA, TTC, mode de règlement) et les éléments de sécurité DGI (QR Code, numéro de normalisation)."
  - question: "Que risque une entreprise qui émet des factures non normalisées ?"
    reponse: "Une amende par facture non émise (art. 168 du LPF) : 10 000 FCFA pour la TEE et le RME, 30 000 FCFA pour le réel simplifié et 50 000 FCFA pour le réel normal. Sans régularisation sous 72 heures, la fermeture administrative du magasin peut être prononcée."
liens:
  - libelle: "Sell Flow, caisse et facturation de La Suite Flow"
    url: "/#digital"
  - libelle: "Une seule saisie : de la caisse à la comptabilité"
    url: "/ressources/une-seule-saisie-sell-flow-comptabilite"
  - libelle: "Compta Flow, logiciel de comptabilité de La Suite Flow"
    url: "/#digital"
---

## Pourquoi la FNE change la facturation

La généralisation de la facture normalisée électronique (FNE) par la Direction Générale des Impôts (DGI) modifie la facturation des entreprises ivoiriennes. Une facture non conforme, sans QR Code fiscal ou non transmise au serveur de la DGI, expose à deux risques : le rejet de la déduction de TVA par les clients professionnels (B2B) et des contrôles inopinés dits « sortie magasin », assortis d'amendes.

## Les mentions obligatoires (art. 144 et 145 bis CGI)

| Bloc | Mentions |
| --- | --- |
| Émetteur | Raison sociale, adresse complète, NCC (numéro de compte contribuable), IDU (identifiant unique de 14 caractères alphanumériques), régime d'imposition (TEE, RME, réel), centre des impôts de rattachement |
| Client | Nom ou raison sociale, adresse, NCC obligatoire pour toute vente à un professionnel |
| Transaction | Date et heure, numéro séquentiel unique et ininterrompu, désignation exacte, prix unitaire HT, taux de TVA, total TTC, mode de règlement |
| Sécurité DGI | QR Code fiscal scannable certifié par l'API de la DGI et numéro de normalisation FNE |

## Sanctions (art. 168 LPF)

| Régime de l'entreprise | Amende par facture non émise |
| --- | ---: |
| TEE et RME | 10 000 FCFA |
| Réel simplifié | 30 000 FCFA |
| Réel normal | 50 000 FCFA |

Sans régularisation sous 72 heures, le magasin s'expose à une fermeture administrative.

## Interconnexion et mode déconnecté

1. Le logiciel envoie les données de la facture (JSON ou XML) au serveur FNE de la DGI par API REST.
2. Le serveur de la DGI valide la transaction et renvoie le numéro de normalisation et le QR Code fiscal.
3. Si la connexion Internet est coupée, le logiciel place la facture dans une file d'attente sécurisée et la réémet automatiquement au retour du réseau, sans bloquer la vente en caisse.

## Ce que décrit Sell Flow

Sell Flow est interconnecté nativement à l'API FNE de la DGI : il imprime le QR Code fiscal sur les tickets de caisse et les factures A4, et met les ventes en file d'attente hors ligne en cas de coupure réseau avant de les transmettre au retour de la connexion. La vente et la facture sont ensuite transmises à Compta Flow.

## Le conseil du praticien

Renseignez le NCC de vos clients professionnels dès la création de leur fiche dans la caisse. Une facture B2B sans NCC du client est rejetée par la DGI et empêche votre client de déduire sa TVA.
