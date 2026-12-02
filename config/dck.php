<?php

/*
|--------------------------------------------------------------------------
| DC-KNOWING — réglages des formulaires du portail
|--------------------------------------------------------------------------
| Les destinataires des notifications internes peuvent être remplacés en
| production via la variable DCK_NOTIFY_RECIPIENTS (adresses séparées par
| des virgules), sans toucher au code.
*/

$recipients = env(
    'DCK_NOTIFY_RECIPIENTS',
    'alexkoffi@dc-knowing.com,dcknowing@gmail.com,constant.keyman@dcknowing.com,infos@dc-knowing.com'
);

return [

    // Équipe qui reçoit chaque demande envoyée depuis le portail.
    'notify_recipients' => array_values(array_filter(array_map('trim', explode(',', $recipients)))),

    // Adresse à laquelle le client répond quand il répond à son e-mail de confirmation.
    'reply_to' => env('DCK_REPLY_TO', 'infos@dc-knowing.com'),

    // Coordonnées affichées dans l'e-mail de confirmation envoyé au client.
    'contact_phone' => env('DCK_CONTACT_PHONE', '+225 07 67 13 19 93'),
    'contact_email' => env('DCK_CONTACT_EMAIL', 'infos@dc-knowing.com'),

    /*
    |----------------------------------------------------------------------
    | Suite Flow — solutions logicielles liées depuis le portail
    |----------------------------------------------------------------------
    | url : adresse publique de la solution. null = inconnue (à fournir par
    | le cabinet) : la carte renvoie alors vers le formulaire de contact
    | (« Demander une démo ») et aucune URL n'est balisée en JSON-LD.
    | description / fonctionnalites : texte visible des cartes de l'accueil
    | (section #digital), repris tel quel dans les données structurées.
    */
    // Site de présentation de La Suite Flow (boutons « Découvrir la Suite Flow » / « Réserver une démo »).
    'suite_url' => env('DCK_SUITE_URL', 'https://suite.dc-knowing.com/'),

    'flow' => [
        'compta' => [
            'nom' => 'Compta Flow',
            'prefixe' => 'Compta',
            'icone' => 'chart',
            'logo' => 'images/dk/flow/compta-flow.png',
            'description' => 'Comptabilité SYSCOHADA révisé, OCR des factures d’achat, rapprochement bancaire',
            'fonctionnalites' => ['Comptabilité SYSCOHADA révisé', 'OCR des factures d’achat', 'Rapprochement bancaire'],
            'url' => env('DCK_FLOW_COMPTA_URL') ?: null, // à fournir
        ],
        'rh' => [
            'nom' => 'RH Flow',
            'prefixe' => 'RH',
            'icone' => 'users',
            'logo' => 'images/dk/flow/rh-flow.png',
            'description' => 'Paie, CNPS, CMU, ITS — bulletins et déclarations au même endroit',
            'fonctionnalites' => ['Paie', 'Déclarations CNPS/CMU', 'Contrats', 'Congés'],
            'url' => env('DCK_FLOW_RH_URL', 'https://rhflow.dc-knowing.com/'),
        ],
        'sell' => [
            'nom' => 'Sell Flow',
            'prefixe' => 'Sell',
            'icone' => 'briefcase',
            'logo' => 'images/dk/flow/sell-flow.png',
            'description' => 'Facturation normalisée FNE/DGI avec QR code et point de vente',
            'fonctionnalites' => ['Facturation normalisée FNE/DGI', 'Point de vente', 'Stocks'],
            'url' => env('DCK_FLOW_SELL_URL') ?: null, // à fournir
        ],
        'task' => [
            'nom' => 'Task Flow',
            'prefixe' => 'Task',
            'icone' => 'document',
            'logo' => 'images/dk/flow/task-flow.png',
            'description' => 'Gestion des tâches et suivi des équipes',
            'fonctionnalites' => ['Tableau Kanban', 'Suivi des échéances', 'Rapport hebdomadaire'],
            'url' => env('DCK_FLOW_TASK_URL') ?: null, // à fournir
        ],
        'legal' => [
            'nom' => 'Legal Flow',
            'prefixe' => 'Legal',
            'icone' => 'scales',
            'logo' => 'images/dk/flow/legal-flow.png',
            'description' => 'Conformité fiscale et juridique, alertes d’échéances',
            'fonctionnalites' => ['Échéancier fiscal', 'Alertes WhatsApp et SMS', 'Échéances légales'],
            'url' => env('DCK_FLOW_LEGAL_URL') ?: null, // à fournir
        ],
    ],

];
