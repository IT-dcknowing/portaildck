<?php

/*
|--------------------------------------------------------------------------
| Actualités & événements du cabinet (page /actualites)
|--------------------------------------------------------------------------
| Ajouter une entrée ici suffit à publier une actualité ou un événement.
|
| - type    : 'evenement' (avec dates, lieu, inscription) ou 'actualite'
| - debut / fin : dates au fuseau d'Abidjan. Un événement est « à venir »
|   avant debut, « en cours » entre debut et fin, « terminé » ensuite.
|   Tant qu'il n'est pas terminé, un bandeau l'annonce sur l'accueil.
| - affiches : images dans public/images/…
*/

return [
    [
        'slug'      => 'journees-portes-ouvertes-2026',
        'type'      => 'evenement',
        'titre'     => 'Journées Portes Ouvertes',
        'accroche'  => 'Découvrez La Suite Flow et repartez avec le diagnostic de votre entreprise à partir de vos données et de sa santé financière.',
        'publie_le' => '2026-11-27',
        'debut'     => '2026-12-16 08:30',
        'fin'       => '2026-12-18 18:00',
        'inscription_url' => 'https://luma.com/adx35b73',
        'mois'      => 'Décembre',
        'jours'     => [
            ['jour' => 'Mercredi', 'date' => '16', 'heure' => '08H30'],
            ['jour' => 'Jeudi',    'date' => '17', 'heure' => '10H30'],
            ['jour' => 'Vendredi', 'date' => '18', 'heure' => '08H30'],
        ],
        'lieu'      => 'Siège du Cabinet DC KNOWING',
        'adresse'   => 'Cocody Riviera 2, Collège André Malraux',
        'points'    => [
            'Démonstrations en direct des 5 applications de La Suite Flow : Sell, RH, Compta, Legal et Task.',
            'Diagnostic de votre entreprise : finances, conformité, performance.',
            'Échanges avec nos experts juridiques, comptables et fiscaux.',
        ],
        'affiches'  => [
            ['src' => 'images/jpo/affiche-jpo-invitation.webp', 'alt' => "Affiche : le cabinet DC-KNOWING vous invite aux Journées Portes Ouvertes, mercredi 16, jeudi 17 et vendredi 18 décembre, au siège, Cocody Riviera 2. Propulsé par La Suite Flow."],
            ['src' => 'images/jpo/affiche-jpo-diagnostic.webp', 'alt' => "Affiche : on analyse la santé de votre entreprise : finances, conformité, performance. Journées Portes Ouvertes les 16, 17 et 18 décembre."],
        ],
    ],
];
