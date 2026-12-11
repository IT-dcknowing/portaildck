<?php

/*
|--------------------------------------------------------------------------
| Publications du back-office (articles, actualités) et médias
|--------------------------------------------------------------------------
| Voir docs/admin/articles-actualites-medias.md.
|
| Les médias sont écrits directement dans public/medias/ : l'hébergement LWS
| ne garantit pas le lien symbolique de « php artisan storage:link ». Ce
| dossier n'est pas versionné : il doit être inclus dans les sauvegardes.
*/

return [
    'medias' => [
        // Dossier physique et préfixe d'URL publique.
        'dossier' => env('DCK_MEDIAS_DOSSIER', public_path('medias')),
        'url' => '/medias',
        // Poids maximal accepté à l'import (Ko).
        'poids_max_ko' => 8192,
        // Largeur maximale après optimisation (px) et qualité WebP (0 à 100).
        'largeur_max' => 2000,
        'qualite_webp' => 82,
        // Formats acceptés à l'import (le SVG est refusé : il peut contenir du script).
        'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
    ],

    // Hôtes autorisés pour les vidéos intégrées (<iframe>) dans le HTML des publications.
    'iframes_autorises' => [
        'www.youtube.com',
        'www.youtube-nocookie.com',
        'player.vimeo.com',
        'www.google.com',      // Google Maps (chemin /maps/embed uniquement)
    ],

    'par_page' => 20,
];
