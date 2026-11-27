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
    'infos@dc-knowing.com,williamskouassi525@gmail.com,alexkoffi@dc-knowing.com,dc-knowing@gmail.com'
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
    'flow' => [
        'rh' => [
            'nom' => 'RH Flow',
            'prefixe' => 'RH',
            'icone' => 'users',
            'description' => 'Paie, CNPS/CMU, contrats, congés — zéro erreur sociale',
            'fonctionnalites' => ['Paie', 'Déclarations CNPS/CMU', 'Contrats', 'Congés'],
            'url' => env('DCK_FLOW_RH_URL', 'https://rhflow.dc-knowing.com/'),
        ],
        'compta' => [
            'nom' => 'Compta Flow',
            'prefixe' => 'Compta',
            'icone' => 'chart',
            'description' => 'Comptabilité OHADA en temps réel, états financiers automatisés',
            'fonctionnalites' => ['Comptabilité OHADA en temps réel', 'États financiers automatisés'],
            'url' => env('DCK_FLOW_COMPTA_URL') ?: null, // à fournir
        ],
        'sell' => [
            'nom' => 'Sell Flow',
            'prefixe' => 'Sell',
            'icone' => 'briefcase',
            'description' => 'CRM, facturation, stocks, relances — pilotez vos ventes',
            'fonctionnalites' => ['CRM', 'Facturation', 'Stocks', 'Relances'],
            'url' => env('DCK_FLOW_SELL_URL') ?: null, // à fournir
        ],
        'legal' => [
            'nom' => 'Legal Flow',
            'prefixe' => 'Legal',
            'icone' => 'scales',
            'description' => 'Documents juridiques, PV, échéances légales — conformité garantie',
            'fonctionnalites' => ['Documents juridiques', 'PV', 'Échéances légales'],
            'url' => env('DCK_FLOW_LEGAL_URL') ?: null, // à fournir
        ],
    ],

];
