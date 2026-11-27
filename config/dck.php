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

];
