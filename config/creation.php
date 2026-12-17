<?php

/*
|--------------------------------------------------------------------------
| Parcours « Création d'entreprise » (spécification du 17/12/2026)
|--------------------------------------------------------------------------
| Pièces à fournir par forme juridique (listes officielles du CEPICI),
| statuts du dossier, moyens de paiement, relances. Les pièces « cabinet »
| sont préparées par DC-KNOWING ; le client se contente de les signer.
| Les montants (honoraires, acompte) sont saisis par le conseiller dans le
| devis du dossier : aucun prix n'est écrit ici.
*/

return [

    // Formes juridiques proposées dans le formulaire.
    'formes' => [
        'ei' => 'Entreprise individuelle',
        'sarl' => 'SARL',
        'sarlu' => 'SARLU (associé unique)',
        'sas' => 'SAS',
        'sasu' => 'SASU (associé unique)',
        'sa' => 'SA',
        'autre' => 'Autre forme / je ne sais pas',
    ],

    // Notaire : 'non', 'facultatif', 'obligatoire'.
    'notaire' => [
        'ei' => 'non', 'sarl' => 'facultatif', 'sarlu' => 'facultatif',
        'sas' => 'obligatoire', 'sasu' => 'obligatoire', 'sa' => 'obligatoire',
    ],

    /*
    | Pièces. 'par' : client | cabinet. 'si' : condition d'application,
    | affichée au client ; la pièce peut alors être marquée « Non concernée ».
    */
    'pieces_communes' => [
        ['cle' => 'identite', 'libelle' => "Copie de la CNI ou du passeport du dirigeant et de chaque associé", 'par' => 'client'],
        ['cle' => 'extrait_naissance', 'libelle' => "Extrait de naissance", 'par' => 'client', 'si' => "si la filiation ne figure pas sur la pièce d'identité"],
        ['cle' => 'local', 'libelle' => "Contrat de bail en 2 exemplaires (sans rature, mot barré ni surcharge), ou titre de propriété, ou attestation de domiciliation", 'par' => 'client'],
        ['cle' => 'plan_localisation', 'libelle' => "Plan de localisation du local", 'par' => 'client'],
        ['cle' => 'casier', 'libelle' => "Extrait de casier judiciaire de moins de 3 mois, ou déclaration sur l'honneur préparée par le cabinet (le casier est alors à fournir dans les 75 jours suivant l'immatriculation)", 'par' => 'client'],
        ['cle' => 'procuration', 'libelle' => "Procuration légalisée et pièce d'identité du mandataire", 'par' => 'client', 'si' => "si une autre personne dépose ou retire le dossier"],
        ['cle' => 'associe_societe', 'libelle' => "Statuts, extrait RCCM et pièce d'identité du représentant de la société associée", 'par' => 'client', 'si' => "si un associé est une société"],
    ],

    'pieces_par_forme' => [
        'ei' => [
            ['cle' => 'certificat_residence', 'libelle' => "Certificat de résidence de moins de 6 mois", 'par' => 'client'],
            ['cle' => 'acte_mariage', 'libelle' => "Extrait d'acte de mariage", 'par' => 'client', 'si' => "si le dirigeant est marié"],
            ['cle' => 'formulaire_pp', 'libelle' => "Formulaire unique « Personne physique »", 'par' => 'cabinet'],
        ],
        'sarl' => [
            ['cle' => 'statuts', 'libelle' => "Statuts : 4 originaux + 1 par associé", 'par' => 'cabinet'],
            ['cle' => 'dsv', 'libelle' => "Déclaration de souscription et de versement (DSV) en 2 exemplaires", 'par' => 'cabinet'],
            ['cle' => 'liste_dirigeants', 'libelle' => "Liste certifiée des dirigeants", 'par' => 'cabinet'],
            ['cle' => 'formulaire_pm', 'libelle' => "Formulaire unique « Personne morale »", 'par' => 'cabinet'],
            ['cle' => 'pv_depot', 'libelle' => "PV de dépôt en 3 exemplaires", 'par' => 'cabinet'],
        ],
        'sas' => [
            ['cle' => 'statuts', 'libelle' => "Statuts : 4 originaux", 'par' => 'cabinet'],
            ['cle' => 'dnsv', 'libelle' => "Déclaration notariée de souscription et de versement (DNSV) en 2 exemplaires", 'par' => 'client', 'si' => "établie chez le notaire"],
            ['cle' => 'liste_dirigeants', 'libelle' => "Liste certifiée des dirigeants et du président", 'par' => 'cabinet'],
            ['cle' => 'formulaire_pm', 'libelle' => "Formulaire unique « Personne morale »", 'par' => 'cabinet'],
            ['cle' => 'pv_depot', 'libelle' => "PV de dépôt en 3 exemplaires", 'par' => 'cabinet'],
        ],
        'sa' => [
            ['cle' => 'statuts_pv', 'libelle' => "Statuts et PV d'assemblée : 5 exemplaires", 'par' => 'cabinet'],
            ['cle' => 'dnsv', 'libelle' => "Déclaration notariée de souscription et de versement (DNSV)", 'par' => 'client', 'si' => "établie chez le notaire"],
            ['cle' => 'liste_dirigeants', 'libelle' => "Liste certifiée des dirigeants et administrateurs", 'par' => 'cabinet'],
            ['cle' => 'commissaire_comptes', 'libelle' => "Désignation d'un commissaire aux comptes", 'par' => 'client'],
        ],
    ],

    // SARLU et SASU suivent les listes de la SARL et de la SAS.
    'alias_formes' => ['sarlu' => 'sarl', 'sasu' => 'sas'],

    // Frais officiels affichés dans le devis, en plus des honoraires du cabinet.
    'frais_officiels' => [
        "RCCM : 10 000 F",
        "Certificat de dépôt : 5 000 F",
        "Enregistrement du bail : 2,5 % du loyer total sur la durée du bail, plus 500 F de timbre par page",
        "Enregistrement du PV : 18 000 F (SAS)",
        "Au-delà de 10 millions de capital : 0,3 % du capital (minimum 18 000 F)",
        "Notaire en plus pour la SAS et la SA",
        "Publication, CNPS et IDU : gratuits",
    ],

    // Statuts du dossier, dans l'ordre de la barre d'avancement.
    'statuts' => [
        'nouvelle' => 'Nouvelle demande',
        'infos_completees' => 'Informations complétées',
        'devis_envoye' => 'Devis envoyé',
        'paiement_prevu_cabinet' => 'Paiement prévu au cabinet',
        'paiement_en_verification' => 'Paiement en vérification',
        'paye' => 'Payé',
        'pieces_completes' => 'Pièces complètes',
        'actes_signes' => 'Actes signés',
        'depose_cepici' => 'Déposé au CEPICI',
        'rccm_obtenu' => 'RCCM obtenu',
        'dfe_obtenue' => 'DFE obtenue',
        'cloture' => 'Clôturé',
        'annule' => 'Annulé',
    ],

    // Statuts qui exigent un paiement (ou un acompte) validé : aucune démarche avant.
    'statuts_apres_paiement' => ['paye', 'pieces_completes', 'actes_signes', 'depose_cepici', 'rccm_obtenu', 'dfe_obtenue', 'cloture'],

    // Statuts des pièces.
    'statuts_pieces' => [
        'manquante' => 'Manquante',
        'recue' => 'Reçue',
        'validee' => 'Validée',
        'a_refaire' => 'À refaire',
        'non_concernee' => 'Non concernée',
    ],

    // Documents remis en fin de dossier (« Mes documents »).
    'documents_finaux' => [
        'rccm' => 'RCCM',
        'idu' => 'IDU',
        'dfe' => 'DFE',
        'statuts' => 'Statuts',
        'autre' => 'Autre document',
    ],

    // Paiement. Numéros affichés au client ; vides tant qu'ils ne sont pas renseignés
    // (le client est alors invité à demander le numéro à son conseiller).
    'paiement' => [
        'wave' => ['libelle' => 'Wave', 'numero' => env('DCK_PAIEMENT_WAVE_NUMERO', ''), 'titulaire' => env('DCK_PAIEMENT_WAVE_TITULAIRE', 'DC-KNOWING')],
        'orange_money' => ['libelle' => 'Orange Money', 'numero' => env('DCK_PAIEMENT_ORANGE_NUMERO', ''), 'titulaire' => env('DCK_PAIEMENT_ORANGE_TITULAIRE', 'DC-KNOWING')],
        'cabinet' => ['libelle' => 'Au cabinet'],
    ],

    // Conseiller attribué par défaut (e-mail d'un compte administrateur) ; vide :
    // le dossier reste sans conseiller et l'équipe (dck.notify_recipients) est prévenue.
    'conseiller_defaut' => env('DCK_CREATION_CONSEILLER', ''),

    // Fichiers déposés par le client.
    'fichiers' => [
        'extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
        'taille_max_ko' => 10240,
        'disque' => 'local',
        'dossier' => 'dossiers-creation',
    ],

    // Code d'accès à l'espace de suivi (6 chiffres, envoyé par e-mail).
    'code' => ['validite_minutes' => 60 * 24 * 7, 'tentatives_max' => 5],

    // Relances (jours) quand informations, paiement ou pièces manquent ; alerte au conseiller.
    'relances' => ['jours' => [2, 5], 'alerte_conseiller' => 7, 'casier_apres_immatriculation' => 60],
];
