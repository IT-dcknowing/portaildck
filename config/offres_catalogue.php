<?php

/*
|--------------------------------------------------------------------------
| Catalogue des offres affiché sur l'accueil (section #offres)
|--------------------------------------------------------------------------
| Source unique des cartes d'offres : rendues en HTML côté serveur
| (visibles par les moteurs) puis relues par le JavaScript de la page
| (filtres par onglet, fenêtre « Souscrire », « Mes devis ») via @json.
| Mêmes champs que l'ancien objet JS OFFRES_DATA :
|   prixMin / prixMax en FCFA (0 / 0 = « Sur devis »), unite = libellé affiché,
|   categories = onglets où l'offre apparaît (à défaut : categorie),
|   ctaRoute = route ouverte par le bouton à la place de la souscription.
| config/offers.php reste le miroir utilisé par l'assistant IA : garder les
| deux fichiers alignés en cas de changement de prix.
*/

return [

    // Offres, dans l'ordre d'affichage.
    'offres' => [
        [
            'id' => 'essentielle',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
            ],
            'tier' => 'Essentielle',
            'iconeCls' => 'ico-shield',
            'nom' => 'Formule Essentielle',
            'tagline' => 'Sécuriser vos bases',
            'clientCible' => 'Entrepreneurs, TPE, activités en création',
            'prixMin' => 100000,
            'prixMax' => 0,
            'unite' => 'HT / mois',
            'recommended' => false,
            'features' => [
                'Tenue comptable SYSCOHADA révisé & télédéclarations DGI',
                'Déclarations sociales CNPS & suivi obligations personnel',
                'Assistance à la formalisation (RCCM, régime fiscal)',
                'Veille échéances fiscales et sociales avec alertes',
            ],
        ],
        [
            'id' => 'croissance',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
            ],
            'tier' => 'Croissance',
            'iconeCls' => 'ico-chart',
            'nom' => 'Formule Croissance',
            'tagline' => 'Piloter votre développement',
            'clientCible' => 'PME structurées en phase de croissance',
            'prixMin' => 250000,
            'prixMax' => 0,
            'unite' => 'HT / mois',
            'recommended' => true,
            'prefixe' => 'Tout Essentielle, plus :',
            'features' => [
                'Tableaux de bord mensuels & suivi budgétaire',
                'Gestion et prévision de trésorerie',
                'États financiers annuels & liasse fiscale SYSCOHADA',
                'Reporting mensuel commenté remis au dirigeant',
            ],
        ],
        [
            'id' => 'premium',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
                'finance',
            ],
            'tier' => 'Premium',
            'iconeCls' => 'ico-crown',
            'nom' => 'Formule Premium',
            'tagline' => 'Direction financière externalisée',
            'clientCible' => 'PME établies, projets d\'investissement',
            'prixMin' => 1000000,
            'prixMax' => 0,
            'unite' => 'HT / mois',
            'recommended' => false,
            'prefixe' => 'Tout Croissance, plus :',
            'features' => [
                'Business plans & recherche de financement',
                'Contrôle de gestion & optimisation fiscale',
                'Assistance contrôles fiscaux et sociaux',
                'Participation aux comités de direction',
            ],
        ],
        [
            'id' => 'presta-diagnostic',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Diagnostic Initial de Gestion',
            'tagline' => 'Audit de votre organisation comptable, fiscale et sociale',
            'prixMin' => 100000,
            'prixMax' => 0,
            'unite' => 'HT à partir de',
            'recommended' => false,
            'features' => [
                'Analyse de l\'organisation comptable existante',
                'Vérification de la conformité fiscale et sociale',
                'Identification des priorités et axes d\'amélioration',
                'Recommandations personnalisées',
                'Remise d\'un rapport de diagnostic',
            ],
        ],
        [
            'id' => 'presta-formalisation',
            'categorie' => 'juridique',
            'categories' => [
                'juridique',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Assistance à la Formalisation',
            'tagline' => 'Créez et mettez votre entreprise en conformité',
            'prixMin' => 150000,
            'prixMax' => 500000,
            'unite' => 'HT',
            'recommended' => true,
            'features' => [
                'Immatriculation CEPICI, RCCM, DFE',
                'Déclaration fiscale et choix du régime adapté',
                'Constitution du dossier juridique complet',
                'Obtention des documents officiels',
            ],
        ],
        [
            'id' => 'presta-etats-financiers',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'États Financiers Annuels & Liasse Fiscale',
            'tagline' => 'Établissement ponctuel de vos comptes annuels',
            'prixMin' => 300000,
            'prixMax' => 0,
            'unite' => 'HT à partir de',
            'recommended' => false,
            'features' => [
                'Bilan, Compte de Résultat et Annexes SYSCOHADA',
                'Liasse fiscale complète',
                'Analyse des principaux ratios financiers',
            ],
        ],
        [
            'id' => 'presta-business-plan',
            'categorie' => 'finance',
            'categories' => [
                'finance',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Business Plan & Étude de Rentabilité',
            'tagline' => 'Un dossier solide pour vos investisseurs et banques',
            'prixMin' => 500000,
            'prixMax' => 0,
            'unite' => 'HT à partir de',
            'recommended' => false,
            'features' => [
                'Analyse du modèle économique',
                'Projections financières 3-5 ans',
                'Plan de financement et BFR',
                'Mémorandum d\'information',
            ],
        ],
        [
            'id' => 'presta-financement',
            'categorie' => 'finance',
            'categories' => [
                'finance',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Montage de Dossier de Financement',
            'tagline' => 'Accédez aux financements bancaires et investisseurs',
            'prixMin' => 500000,
            'prixMax' => 0,
            'unite' => 'HT à partir de (+ success fee)',
            'recommended' => true,
            'features' => [
                'Constitution du dossier bancaire complet',
                'Préparation aux rendez-vous banques',
                'Accompagnement dans les négociations',
                'Honoraire de succès selon montant obtenu',
            ],
        ],
        [
            'id' => 'presta-controle-fiscal',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
                'finance',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Assistance Contrôle Fiscal ou Social',
            'tagline' => 'Un expert à vos côtés face à l\'administration',
            'prixMin' => 100000,
            'prixMax' => 150000,
            'unite' => 'HT / jour',
            'recommended' => false,
            'features' => [
                'Préparation du dossier et des justificatifs',
                'Présence lors du contrôle sur site',
                'Rédaction des réponses aux notifications',
            ],
        ],
        [
            'id' => 'presta-formation',
            'categorie' => 'formation',
            'categories' => [
                'formation',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Formation du Personnel',
            'tagline' => 'Montez en compétence sur la gestion d\'entreprise',
            'prixMin' => 150000,
            'prixMax' => 300000,
            'unite' => 'HT / jour',
            'recommended' => false,
            'features' => [
                'Comptabilité générale et analytique',
                'Fiscalité ivoirienne pratique',
                'Outils de gestion et logiciels comptables',
                'Programme adapté à vos besoins',
            ],
        ],
        [
            'id' => 'presta-systeme-comptable',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Mise en Place d\'un Système Comptable',
            'tagline' => 'Structuration de vos procédures et outils internes',
            'prixMin' => 500000,
            'prixMax' => 0,
            'unite' => 'HT à partir de',
            'recommended' => false,
            'features' => [
                'Organisation du classement et des procédures comptables',
                'Paramétrage du logiciel comptable adapté',
                'Formation du personnel aux procédures',
                'Documentation des processus internes',
            ],
        ],
        [
            'id' => 'presta-consultation',
            'categorie' => 'comptabilite',
            'categories' => [
                'comptabilite',
                'finance',
                'juridique',
            ],
            'tier' => 'Ponctuel',
            'nom' => 'Consultation Ponctuelle',
            'tagline' => 'Un avis d\'expert sur une question précise',
            'prixMin' => 50000,
            'prixMax' => 200000,
            'unite' => 'HT / consultation',
            'recommended' => false,
            'features' => [
                'Note de conseil fiscal ou de gestion',
                'Analyse d\'une situation spécifique',
                'Recommandations écrites',
            ],
        ],
        [
            'id' => 'jur-secretariat',
            'categorie' => 'juridique',
            'tier' => 'Abonnement',
            'nom' => 'Secrétariat Juridique Annuel',
            'tagline' => 'Votre conformité légale gérée toute l\'année',
            'prixMin' => 180000,
            'prixMax' => 180000,
            'unite' => 'HT / an',
            'recommended' => false,
            'features' => [
                'Tenue des Assemblées Générales',
                'Rédaction des PV de décisions',
                'Mise à jour du registre de commerce',
                'Veille réglementaire et alertes échéances',
                'Hotline juridique illimitée',
            ],
        ],
        [
            'id' => 'formation-fdfp',
            'categorie' => 'formation',
            'categories' => [
                'formation',
            ],
            'tier' => 'Formation',
            'nom' => 'Formation Professionnelle FDFP',
            'tagline' => 'Programmes certifiés agréés FDFP, prise en charge possible',
            'prixMin' => 0,
            'prixMax' => 0,
            'unite' => 'Sur devis',
            'recommended' => false,
            'cta' => 'Consulter →',
            'features' => [
                'Comptabilité générale et analytique',
                'Fiscalité ivoirienne pratique',
                'Droit des affaires et management',
                'IA, bureautique avancée, outils digitaux',
                'Logiciels de gestion et ERP',
                'Programmes certifiés agréés FDFP',
            ],
            'ctaRoute' => 'services.formation',
        ],
    ],

    'grille' => [
        [
            'profil' => 'Entrepreneur individuel / TPE',
            'ca' => 'CA < 50 millions',
            'essentielle' => '100 000 – 150 000',
            'croissance' => 'Non proposé',
            'premium' => 'Non proposé',
        ],
        [
            'profil' => 'Petite entreprise',
            'ca' => 'CA 50 à 200 millions',
            'essentielle' => '150 001 – 200 000',
            'croissance' => '250 000 – 500 000',
            'premium' => 'Non proposé',
        ],
        [
            'profil' => 'PME',
            'ca' => 'CA 200 millions à 1 milliard',
            'essentielle' => '200 000 – 500 000',
            'croissance' => '500 001 – 1 000 000',
            'premium' => '1 000 000 – 1 500 000',
        ],
        [
            'profil' => 'Entreprise structurée',
            'ca' => 'CA > 1 milliard',
            'essentielle' => 'Sur devis',
            'croissance' => 'Sur devis',
            'premium' => 'Sur devis',
        ],
    ],

    // Formules présentées en tête des onglets « Tous » et « Comptabilité ».
    'formules_ids' => ['essentielle', 'croissance', 'premium'],

    // Grille tarifaire, version mobile : libellé et phrase de chaque formule.
    'grille_formules' => [
        ['key' => 'essentielle', 'name' => 'Essentielle', 'description' => 'Sécurisez vos bases et vos obligations.'],
        ['key' => 'croissance', 'name' => 'Croissance', 'description' => 'Pilotez votre activité avec des indicateurs fiables.'],
        ['key' => 'premium', 'name' => 'Premium', 'description' => 'Bénéficiez d’une direction financière externalisée.'],
    ],

    'grille_note' => 'Les montants sont indicatifs. Chaque proposition fait l’objet d’un devis personnalisé après diagnostic.',

    // Avantages fidélité : [mise en avant, suite du texte].
    'fidelite' => [
        ['-10%', 'pour tout engagement annuel réglé d\'avance'],
        ['1ᵉʳ mois offert', 'pour un engagement de 12 mois'],
    ],

];
