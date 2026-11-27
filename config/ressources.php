<?php

/*
|--------------------------------------------------------------------------
| Centre de ressources (/ressources)
|--------------------------------------------------------------------------
| Les articles sont des fichiers Markdown avec en-tête YAML, rangés dans
| `dossier` (voir resources/content/ressources/README.md).
|
| `axes` : thématiques du centre de ressources. Chaque axe est une page
| pilier (section /ressources#{slug}) qui regroupe ses articles et renvoie
| vers les services / logiciels Flow associés. Le champ `axe` d'un article
| référence l'une de ces clés.
|
| Liens : `route` (nom de route Laravel) ou `url` (URL absolue). Ne mettre
| que des URLs réelles : seuls le portail et RH Flow ont un domaine connu.
*/

return [
    'dossier' => env('DCK_RESSOURCES_DIR', resource_path('content/ressources')),

    'axes' => [
        'fiscalite' => [
            'nom'         => 'Fiscalité',
            'description' => 'Obligations déclaratives, impôts et échéances fiscales des entreprises.',
            'liens'       => [
                ['libelle' => "Centre de Gestion Agréé (CGA)", 'route' => 'services.cga'],
                ['libelle' => 'Nos offres d’accompagnement', 'route' => 'services.offres'],
            ],
        ],
        'comptabilite-ohada' => [
            'nom'         => 'Comptabilité OHADA',
            'description' => 'Tenue comptable, états financiers et normes comptables de l’espace OHADA.',
            'liens'       => [
                ['libelle' => "Centre de Gestion Agréé (CGA)", 'route' => 'services.cga'],
                ['libelle' => 'Compta Flow, logiciel de comptabilité de La Suite Flow', 'url' => '/#digital'],
            ],
        ],
        'paie-rh' => [
            'nom'         => 'Paie & RH',
            'description' => 'Paie, déclarations sociales et gestion des ressources humaines.',
            'liens'       => [
                ['libelle' => 'Logiciel de paie et RH : RH Flow', 'url' => 'https://rhflow.dc-knowing.com/'],
                ['libelle' => 'Formations du cabinet', 'route' => 'services.formation'],
            ],
        ],
        'facturation-digitalisation' => [
            'nom'         => 'Facturation & digitalisation',
            'description' => 'Facture normalisée électronique, interconnexion des outils de gestion et protection des données.',
            'liens'       => [
                ['libelle' => 'Sell Flow, caisse et facturation de La Suite Flow', 'url' => '/#digital'],
                ['libelle' => 'Nos offres d’accompagnement', 'route' => 'services.offres'],
            ],
        ],
        'pilotage-financement' => [
            'nom'         => 'Pilotage & financement',
            'description' => 'Direction financière, dossier de financement bancaire, diagnostic d’entreprise et pilotage des équipes.',
            'liens'       => [
                ['libelle' => 'Nos offres d’accompagnement', 'route' => 'services.offres'],
                ['libelle' => 'Task Flow, pilotage des tâches de La Suite Flow', 'url' => '/#digital'],
            ],
        ],
        'juridique' => [
            'nom'         => 'Juridique',
            'description' => 'Vie de la société : création, modifications statutaires, actes juridiques et radiation.',
            'liens'       => [
                ['libelle' => 'Création d’entreprise', 'route' => 'services.creation'],
                ['libelle' => 'Modification de société', 'route' => 'services.modification'],
                ['libelle' => 'Actes juridiques', 'route' => 'services.juridique'],
                ['libelle' => 'Radiation de société', 'route' => 'services.radiation'],
            ],
        ],
    ],
];
