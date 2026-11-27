---
titre: "Facture normalisée électronique (FNE) : mentions obligatoires, QR Code et risques de contrôle"
slug: facture-normalisee-electronique-fne-dgi
resume: "La facture normalisée électronique de la DGI impose des mentions précises (NCC, IDU, numéro séquentiel, QR Code fiscal). Liste des mentions, fonctionnement de l’interconnexion et du mode déconnecté, sanctions citées et conseil sur le NCC client."
axe: facturation-digitalisation
categorie: "Facturation, normalisation & digitalisation"
auteur: pole-droit-fiscal-numerique
relecteur: directeur-general
publie_le: 2026-11-27
mis_a_jour: 2026-11-27
# derniere_verification : à renseigner par le relecteur une fois les sources et calculs contrôlés
prochaine_revision: 2026-12-15
statut: a_verifier   # passer à « publie » uniquement après la procédure de docs/seo/recueil-points-a-valider.md
sources:
  - intitule: "Code général des impôts 2026"
    autorite: "Direction Générale des Impôts (Côte d’Ivoire)"
    reference: "Articles 144, 145 et 145 bis"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
  - intitule: "Livre de procédures fiscales"
    autorite: "Direction Générale des Impôts (Côte d’Ivoire)"
    reference: "Articles 13 bis à 13 sexies et 168"
    # url : lien vers le texte officiel à ajouter ; consulte_le : date de consultation
a_retenir:
  - "Tout professionnel doit délivrer une facture normalisée électronique à chaque vente ou prestation (art. 144 CGI)."
  - "Une facture B2B doit porter le NCC du client, faute de quoi elle peut être rejetée et empêcher la déduction de TVA du client."
  - "La facture porte un QR Code fiscal et un numéro de normalisation délivrés par la DGI."
  - "En cas de coupure Internet, le logiciel doit mettre les factures en file d’attente et les réémettre au retour du réseau."
faq:
  - question: "Quelles mentions une facture normalisée doit-elle comporter ?"
    reponse: "L’identification de l’émetteur (raison sociale, adresse, NCC, IDU, régime, centre des impôts), celle du client (NCC pour les professionnels), le détail de la transaction (date et heure, numéro séquentiel, désignation, prix HT, TVA, TTC, mode de règlement) et les éléments de sécurité DGI (QR Code, numéro de normalisation)."
  - question: "Que risque une entreprise qui émet des factures non normalisées ?"
    reponse: "Le recueil cite une amende égale à 100 % du montant de la transaction et une fermeture administrative temporaire (art. 168 LPF). Sanction à confirmer sur le texte officiel. [À valider]"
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
| Émetteur | Raison sociale, adresse complète, NCC (numéro de compte contribuable), IDU (identifiant unique à 14 caractères), régime d'imposition (TEE, RME, réel), centre des impôts de rattachement |
| Client | Nom ou raison sociale, adresse, NCC obligatoire pour toute vente à un professionnel |
| Transaction | Date et heure, numéro séquentiel unique et ininterrompu, désignation exacte, prix unitaire HT, taux de TVA, total TTC, mode de règlement |
| Sécurité DGI | QR Code fiscal scannable certifié par l'API de la DGI et numéro de normalisation FNE |

*Format de l'IDU et liste exacte des mentions à confirmer sur les textes.* [À valider]

## Sanctions citées (art. 168 LPF)

Le recueil cite, pour l'émission de factures non normalisées ou la dissimulation de ventes, une amende égale à 100 % du montant de la transaction et une fermeture administrative temporaire de l'établissement. [À valider]

## Interconnexion et mode déconnecté

1. Le logiciel envoie les données de la facture (JSON ou XML) au serveur FNE de la DGI par API REST.
2. Le serveur de la DGI valide la transaction et renvoie le numéro de normalisation et le QR Code fiscal.
3. Si la connexion Internet est coupée, le logiciel place la facture dans une file d'attente sécurisée et la réémet automatiquement au retour du réseau, sans bloquer la vente en caisse.

## Ce que décrit Sell Flow

Selon le cabinet, Sell Flow est relié à l'API FNE de la DGI, imprime le QR Code sur les tickets de caisse et les factures A4, gère l'envoi en arrière-plan lors des coupures et transmet la vente et la facture à Compta Flow. Le statut de l'interconnexion avec la DGI et les performances annoncées sont à confirmer par le responsable produit. [À valider]

## Le conseil du praticien

Renseignez le NCC de vos clients professionnels dès la création de leur fiche dans la caisse. Une facture B2B sans NCC du client est rejetée par la DGI et empêche votre client de déduire sa TVA.
