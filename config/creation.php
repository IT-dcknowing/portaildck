<?php

/*
|--------------------------------------------------------------------------
| Suivi par e-mail des demandes de formalisation (cahier du 18/12/2026)
|--------------------------------------------------------------------------
| docs/creation/automatisation-formalisation.md : le prospect remplit le
| formulaire existant, reçoit 5 minutes plus tard un e-mail adapté à sa forme
| juridique (documents à fournir, questions complémentaires) et répond par
| e-mail. Aucun prix, aucun devis, aucun compte. Réception des réponses :
| docs/creation/reception-emails.md.
*/

return [

    /*
    | Prestations suivies par e-mail. Seule l'assistance à la formalisation
    | est active : pour étendre le suivi à une autre prestation, ajouter une
    | entrée (identifiants d'offre du catalogue, type de formulaire) et son
    | contenu d'e-mail.
    */
    'prestations' => [
        'formalisation' => [
            'actif' => (bool) env('DCK_FORMALISATION_SUIVI', true),
            'libelle' => "Assistance à la formalisation (création d'entreprise)",
            // Formulaires du portail (types de App\Services\FormSubmission) rattachés à la prestation.
            'formulaires' => ['creation'],
            // Devis « Mes devis » / « Nos offres » : identifiant de l'offre, ou libellé reconnu.
            'offres' => ['presta-formalisation'],
            'motif_offre' => '/formalisation|cr[ée]ation d.?entreprise/iu',
        ],
    ],

    // Formes juridiques proposées dans le formulaire /creation.
    'formes' => [
        'ei' => 'Entreprise individuelle',
        'sarl' => 'SARL',
        'sarlu' => 'SARLU (associé unique)',
        'sas' => 'SAS',
        'sasu' => 'SASU (associé unique)',
        'sa' => 'SA',
        'autre' => 'Autre forme / je ne sais pas',
    ],

    // Formes à associé unique : on ne demande ni le nombre d'associés ni la répartition.
    'formes_unipersonnelles' => ['ei', 'sarlu', 'sasu'],

    // Notaire : 'non', 'facultatif', 'obligatoire' (rappel pour le cabinet).
    'notaire' => [
        'ei' => 'non', 'sarl' => 'facultatif', 'sarlu' => 'facultatif',
        'sas' => 'obligatoire', 'sasu' => 'obligatoire', 'sa' => 'obligatoire',
    ],

    /*
    | Documents par forme juridique (listes officielles du CEPICI).
    | 'par' : client (demandé dans l'e-mail) ou cabinet (acte préparé par
    | DC-KNOWING, jamais demandé au prospect). 'si' : condition d'application.
    */
    'pieces_communes' => [
        ['cle' => 'identite', 'libelle' => "Copie de la CNI ou du passeport du dirigeant et de chaque associé", 'par' => 'client'],
        ['cle' => 'extrait_naissance', 'libelle' => "Extrait de naissance", 'par' => 'client', 'si' => "si la filiation ne figure pas sur la pièce d'identité"],
        ['cle' => 'local', 'libelle' => "Contrat de bail en 2 exemplaires (sans rature, mot barré ni surcharge), ou titre de propriété, ou attestation de domiciliation", 'par' => 'client'],
        ['cle' => 'plan_localisation', 'libelle' => "Plan de localisation du local", 'par' => 'client'],
        ['cle' => 'casier', 'libelle' => "Extrait de casier judiciaire de moins de 3 mois (à défaut, le cabinet prépare une déclaration sur l'honneur et le casier est à fournir dans les 75 jours suivant l'immatriculation)", 'par' => 'client'],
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
        ],
        'sas' => [
            ['cle' => 'statuts', 'libelle' => "Statuts : 4 originaux", 'par' => 'cabinet'],
            ['cle' => 'dnsv', 'libelle' => "Déclaration notariée de souscription et de versement (DNSV) en 2 exemplaires", 'par' => 'client', 'si' => "établie chez le notaire, après le dépôt du capital"],
            ['cle' => 'liste_dirigeants', 'libelle' => "Liste certifiée des dirigeants et du président", 'par' => 'cabinet'],
            ['cle' => 'formulaire_pm', 'libelle' => "Formulaire unique « Personne morale »", 'par' => 'cabinet'],
        ],
        'sa' => [
            ['cle' => 'statuts_pv', 'libelle' => "Statuts et PV d'assemblée : 5 exemplaires", 'par' => 'cabinet'],
            ['cle' => 'dnsv', 'libelle' => "Déclaration notariée de souscription et de versement (DNSV)", 'par' => 'client', 'si' => "établie chez le notaire, après le dépôt du capital"],
            ['cle' => 'liste_dirigeants', 'libelle' => "Liste certifiée des dirigeants et administrateurs", 'par' => 'cabinet'],
            ['cle' => 'commissaire_comptes', 'libelle' => "Nom et accord écrit du commissaire aux comptes pressenti", 'par' => 'client'],
        ],
    ],

    // SARLU et SASU suivent les listes de la SARL et de la SAS.
    'alias_formes' => ['sarlu' => 'sarl', 'sasu' => 'sas'],

    /*
    | Statuts de suivi (cahier §5). Les trois étapes « à examiner », « offre à
    | préparer » et « offre envoyée », ainsi que « clos » et « annulé », sont
    | posées à la main par le cabinet ; les autres sont automatiques.
    */
    'statuts' => [
        'nouvelle' => 'Nouvelle demande reçue',
        'confirmation_envoyee' => 'Email de confirmation envoyé',
        'attente_reponse' => 'En attente de réponse du prospect',
        'reponse_recue' => 'Réponse reçue',
        'documents_recus' => 'Documents reçus',
        'a_examiner' => 'Dossier à examiner',
        'offre_a_preparer' => 'Offre à préparer',
        'offre_envoyee' => 'Offre envoyée',
        'clos' => 'Clos',
        'annule' => 'Annulé',
    ],

    // Statuts que le cabinet peut poser à la main depuis la fiche.
    'statuts_manuels' => ['a_examiner', 'offre_a_preparer', 'offre_envoyee', 'clos', 'annule'],

    // Statuts terminés : plus de rattachement par adresse d'expéditeur, plus d'alerte.
    'statuts_termines' => ['clos', 'annule'],

    // Conseiller attribué par défaut (e-mail d'un compte administrateur) ; vide :
    // le dossier reste sans conseiller et l'équipe (dck.notify_recipients) est prévenue.
    'conseiller_defaut' => env('DCK_CREATION_CONSEILLER', ''),

    /*
    | E-mail de confirmation : délai après la soumission (minutes), nombre
    | maximal de tentatives d'envoi (le cabinet est alerté au-delà), et adresse
    | de réception des réponses (Reply-To, affichée en clair dans l'e-mail).
    */
    'confirmation' => [
        'delai_minutes' => (int) env('DCK_FORMALISATION_DELAI_MINUTES', 5),
        'tentatives_max' => 5,
        // Adresse où le prospect répond : dcknowing@gmail.com, la boîte la plus suivie par le cabinet.
        'reply_to' => env('DCK_FORMALISATION_REPLY_TO') ?: 'dcknowing@gmail.com',
        // Copie cachée de chaque e-mail envoyé au prospect à l'adresse de réception (infos@,
        // redirigée vers l'équipe) : le cabinet voit passer tout ce qui est envoyé.
        'copie_cabinet' => filter_var(env('DCK_FORMALISATION_COPIE_CABINET', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    | Réception des réponses du prospect (docs/creation/reception-emails.md).
    | OPTION, désactivée par défaut : relève IMAP toutes les 5 minutes de la boîte de réponse
    | dcknowing@gmail.com (imap.gmail.com) ; active seulement quand le mot de passe d'application
    | Gmail est renseigné (DCK_INBOUND_IMAP_PASSWORD). Sans elle, les réponses arrivent simplement
    | dans la boîte Gmail.
    | Webhook : POST /webhooks/email-entrant, désactivé tant que le secret est vide.
    */
    'reception' => [
        'imap' => [
            'host' => env('DCK_INBOUND_IMAP_HOST', 'imap.gmail.com'),
            'port' => (int) env('DCK_INBOUND_IMAP_PORT', 993),
            'encryption' => env('DCK_INBOUND_IMAP_ENCRYPTION', 'ssl'),
            'validate_cert' => (bool) env('DCK_INBOUND_IMAP_VALIDATE_CERT', true),
            'username' => env('DCK_INBOUND_IMAP_USERNAME', 'dcknowing@gmail.com'),
            'password' => env('DCK_INBOUND_IMAP_PASSWORD', ''),
            'folder' => env('DCK_INBOUND_IMAP_FOLDER', 'INBOX'),
            // Dossier où ranger les messages rattachés à un dossier (créé au besoin) ; vide : laissés en place.
            // Les autres messages de la boîte ne sont jamais touchés (ni lus, ni déplacés).
            'folder_traites' => env('DCK_INBOUND_IMAP_FOLDER_TRAITES', 'Traites'),
            'messages_par_releve' => 30,
        ],
        /*
        | Boîte partagée (infos@ reçoit aussi le courrier ordinaire du cabinet) : un e-mail sans
        | lien avec une demande de formalisation (ni fil, ni référence, ni expéditeur connu, ni mot
        | « formalisation ») est laissé à l'équipe, sans être enregistré ni signalé.
        | false pour une boîte dédiée : tout message non rattaché est conservé et signalé.
        */
        'boite_partagee' => (bool) env('DCK_INBOUND_BOITE_PARTAGEE', true),
        'webhook_secret' => env('DCK_INBOUND_WEBHOOK_SECRET', ''),
        // Adresses du cabinet : un message qui en vient n'est jamais traité (boucle).
        'adresses_cabinet' => array_values(array_filter(array_map('trim', explode(',', (string) env('DCK_INBOUND_ADRESSES_CABINET', ''))))),
    ],

    // Pièces jointes reçues : stockage privé, types acceptés, taille maximale par fichier.
    'pieces_jointes' => [
        'disque' => 'local',
        'dossier' => 'dossiers-creation',
        'dossier_non_rattaches' => 'emails-entrants',
        'extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'odt'],
        'taille_max_ko' => (int) env('DCK_INBOUND_PJ_MAX_KO', 10240),
        'max_par_message' => 20,
        // Petites images intégrées au corps (logos de signature) : ignorées sans être signalées.
        'images_integrees_min_ko' => 15,
    ],

    // Le cabinet est prévenu quand un prospect n'a pas répondu après ce nombre de jours
    // (aucune relance automatique du prospect).
    'alerte_sans_reponse_jours' => (int) env('DCK_FORMALISATION_ALERTE_JOURS', 5),
];
