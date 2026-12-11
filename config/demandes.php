<?php

/*
|--------------------------------------------------------------------------
| Demandes reçues par les formulaires publics (back-office)
|--------------------------------------------------------------------------
| Libellés des types de formulaire et des champs. Un instantané des libellés
| est enregistré avec chaque demande : si un formulaire évolue, les anciennes
| demandes restent lisibles. Un champ sans libellé est affiché sous sa clé.
*/

return [

    'types' => [
        'cga' => 'Adhésion CGA',
        'creation' => "Création d'entreprise",
        'modification' => "Modification d'entreprise",
        'radiation' => "Radiation d'entreprise",
        'contact' => 'Demande de contact',
        'formation' => 'Pré-inscription formation',
        'devis' => 'Demande de devis',
        'evenement' => 'Inscription à un événement',
        'rappel' => "Demande de rappel (assistant)",
    ],

    // Paramètres de provenance mémorisés à l'arrivée sur le site (middleware CaptureProvenance).
    'provenance' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'],

    // Libellés communs à tous les formulaires.
    'libelles' => [
        'nom' => 'Nom',
        'email' => 'E-mail',
        'telephone' => 'Téléphone',
        'tel' => 'Téléphone',
        'entreprise' => 'Entreprise',
        'ville' => 'Ville',
        'message' => 'Message',
        'certification' => 'Certification sur l’honneur',
        'created_at' => 'Créé le',
        'updated_at' => 'Mis à jour le',
        'user_id' => 'Compte utilisateur',
        'statut' => 'Statut',
        'id' => 'Identifiant',
    ],

    // Libellés propres à chaque formulaire (prioritaires sur les libellés communs).
    'libelles_par_type' => [
        'creation' => [
            'formejuridique' => 'Forme juridique', 'denomination' => 'Dénomination sociale',
            'capital' => 'Capital social (FCFA)', 'nombre_associes' => "Nombre d'associés",
            'objet_social' => 'Objet social', 'nom' => 'Représentant légal', 'siege_social' => 'Siège social',
            'duree' => 'Durée (années)',
            // Table historique « entreprises »
            'forme_juridique' => 'Forme juridique', 'denomination_sociale' => 'Dénomination sociale',
            'capital_social' => 'Capital social (FCFA)', 'duree_entreprise' => 'Durée (années)',
            'nom_representant' => 'Représentant légal', 'demandes_entreprises' => 'Suivi de la demande (historique)',
            'company_name' => 'Entreprise', 'legal_form' => 'Forme juridique', 'siret' => 'N° RCCM',
            'address' => 'Adresse', 'postal_code' => 'Code postal', 'city' => 'Ville', 'creation_status' => 'État',
        ],
        'modification' => [
            'type_modification' => 'Type de modification', 'forme_juridique' => 'Forme juridique',
            'denomination' => 'Dénomination actuelle', 'capital' => 'Capital actuel (FCFA)',
            'nb_associes' => "Nombre d'associés", 'objet' => 'Description de la modification',
            'siege' => 'Siège social',
            // Table historique « modifications_entreprise »
            'denomination_sociale' => 'Dénomination sociale', 'capital_social' => 'Capital social (FCFA)',
            'nombre_associes' => "Nombre d'associés", 'objet_social' => 'Objet social', 'siege_social' => 'Siège social',
            'description' => 'Description', 'nom_demandeur' => 'Demandeur', 'date_demande' => 'Date de la demande',
        ],
        'radiation' => [
            'company_name' => "Nom de l'entreprise", 'siret' => 'N° RCCM', 'legal_form' => 'Forme juridique',
            'custom_legal_form' => 'Forme juridique (précision)', 'reason' => 'Motif',
            'date_radiation' => 'Date souhaitée', 'contact_name' => 'Nom', 'contact_email' => 'E-mail',
            'contact_phone' => 'Téléphone',
        ],
        'contact' => [
            'service' => 'Service souhaité', 'besoin' => 'Besoin',
        ],
        'formation' => [
            'formation' => 'Formation',
        ],
        'devis' => [
            'client' => 'Nom', 'forme' => 'Forme juridique', 'siret' => 'N° RCCM / identifiant',
            'offre' => 'Offre', 'categorie' => 'Catégorie', 'objet' => 'Objet de la demande',
            'dateDemarrage' => 'Date de démarrage souhaitée', 'montant' => 'Montant indicatif (FCFA HT)',
            'unite' => 'Unité', 'id' => 'Référence du devis', 'date' => 'Date du devis',
        ],
        'evenement' => [
            'jour' => 'Jour choisi', 'evenement' => 'Événement', 'evenement_titre' => "Titre de l'événement",
            'creneau' => 'Créneau',
        ],
        'rappel' => [
            'nom' => 'Nom', 'telephone' => 'Téléphone à rappeler',
        ],
        'cga' => [
            'uuid' => 'Identifiant du dossier', 'etape' => 'Étape atteinte',
            'raison_sociale' => 'Raison sociale', 'sigle' => 'Sigle', 'forme_juridique' => 'Forme juridique',
            'capital' => 'Capital social (FCFA)', 'rccm' => 'RCCM', 'ncc' => 'Compte contribuable (NCC)',
            'siege_commune' => 'Commune du siège', 'siege_section' => 'Section', 'siege_parcelle' => 'Parcelle',
            'activites' => 'Principales activités', 'code_activite' => 'Code activité',
            'date_debut_activite' => "Date de début d'activité", 'chiffre_affaires' => "Chiffre d'affaires (FCFA)",
            'regime' => "Régime d'imposition", 'cdi' => 'CDI de rattachement', 'exercice_comptable' => 'Exercice comptable',
            'signataire_nom' => 'Signataire', 'signataire_qualite' => 'Qualité du signataire',
            'signataire_telephone' => 'Téléphone du signataire', 'signataire_email' => 'E-mail du signataire',
            'nb_salaries' => 'Nombre de salariés', 'cnps_immatricule' => 'Immatriculé à la CNPS', 'cnps_numero' => 'Numéro CNPS',
            'mois_avance' => "Mois d'avance", 'montants' => 'Montants calculés',
            'accepte_contrat_at' => 'Contrat et présentation acceptés le', 'accepte_frais_at' => 'Frais hors honoraires acceptés le',
            'consentement_donnees_at' => 'Consentement données personnelles le', 'soumis_at' => 'Soumis le',
            'doublon_signale' => 'Doublon NCC / RCCM signalé', 'reprise_envoyee_at' => 'Lien de reprise envoyé le',
            'ticket' => 'Ticket', 'tickets' => 'Tickets', 'pieces' => 'Pièces jointes', 'motif_refus' => 'Motif de refus',
            // Ancien formulaire « client_cga »
            'secteur' => "Secteur d'activité", 'effectif' => 'Effectif', 'services' => 'Services souhaités',
            'nom_commercial' => 'Nom commercial', 'num_contribuable' => 'N° contribuable', 'idu' => 'IDU',
            'centre_impots' => 'Centre des impôts', 'type_regime' => "Régime d'imposition", 'tva' => 'TVA',
            'exercice' => 'Exercice', 'localisation_geo' => 'Localisation', 'section' => 'Section', 'parcelle' => 'Parcelle',
            'siege' => 'Siège', 'boite_postale' => 'Boîte postale', 'chiffre_affaire' => "Chiffre d'affaires",
            'debut_activite' => "Début d'activité", 'representant_legal' => 'Représentant légal',
            'qualite_representant' => 'Qualité du représentant', 'cabinet_compta' => 'Cabinet comptable',
            'email_compta' => 'E-mail du comptable', 'tel_compta' => 'Téléphone du comptable', 'cnps' => 'CNPS',
            'cnps_num' => 'Numéro CNPS', 'attachment' => 'Pièce jointe', 'newsletter' => 'Lettre d’information',
        ],
    ],
];
