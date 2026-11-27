<?php

/*
|--------------------------------------------------------------------------
| Pages de services : fil d'Ariane et données structurées « Service »
|--------------------------------------------------------------------------
| Clé = nom de route. « ariane » = dernier maillon du fil d'Ariane visible
| (Accueil › Services › …). « service » = nœud schema.org Service émis dans
| le <body> de la page ; sa description reprend MOT POUR MOT l'introduction
| visible de la page (à modifier aux deux endroits ensemble).
| Page sans « service » (ex. catalogue des offres) : fil d'Ariane seul.
*/

return [

    'services.cga' => [
        'ariane' => 'Centre de Gestion Agréé (CGA)',
        'service' => [
            'name' => 'Centre de Gestion Agréé (CGA)',
            'serviceType' => 'Centre de gestion agréé',
            'description' => "DC-KNOWING pilote votre conformité fiscale et vous fait bénéficier des avantages légaux réservés aux adhérents des Centres de Gestion Agréés en Côte d'Ivoire.",
        ],
    ],

    'services.formation' => [
        'ariane' => 'Formation professionnelle',
        'service' => [
            'name' => 'Formation professionnelle',
            'serviceType' => 'Formation professionnelle',
            'description' => 'Former des professionnels capables de comprendre, décider et agir. Programmes certifiés agréés FDFP, du Pack Forfaitaire aux formations spécialisées.',
        ],
    ],

    'services.creation' => [
        'ariane' => "Création d'entreprise",
        'service' => [
            'name' => "Création d'entreprise en Côte d'Ivoire",
            'serviceType' => "Création d'entreprise",
            'description' => "Accompagnement personnalisé par nos experts juridiques jusqu'à l'obtention de votre certificat de création",
        ],
    ],

    'services.modification' => [
        'ariane' => "Modification d'entreprise",
        'service' => [
            'name' => "Modification statutaire d'entreprise",
            'serviceType' => "Modification d'entreprise",
            'description' => 'Accompagnement personnalisé pour toutes vos démarches de modification statutaire en Côte d\'Ivoire.',
        ],
    ],

    'services.radiation' => [
        'ariane' => "Radiation d'entreprise",
        'service' => [
            'name' => "Radiation d'entreprise",
            'serviceType' => "Radiation d'entreprise",
            'description' => 'Accompagnement expert pour la fermeture de votre structure en toute conformité légale et fiscale.',
        ],
    ],

    'services.juridique' => [
        'ariane' => 'Services juridiques & corporate',
        'service' => [
            'name' => 'Services juridiques & corporate',
            'serviceType' => 'Conseil juridique aux entreprises',
            'description' => 'Création, modification ou radiation — nos juristes spécialisés en droit ivoirien vous accompagnent de A à Z avec rigueur et réactivité.',
        ],
    ],

    'services.offres' => [
        'ariane' => 'Nos offres',
    ],

];
