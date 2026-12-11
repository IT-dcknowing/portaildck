<?php

/*
|--------------------------------------------------------------------------
| Mesure d'audience (GA4, pixel Meta) : soumise au consentement
|--------------------------------------------------------------------------
| Identifiants vides par défaut : tant qu'ils le sont, aucun script tiers
| n'est chargé et aucun bandeau de consentement n'est affiché.
| Une fois renseignés (.env), le bandeau apparaît et les scripts ne sont
| chargés qu'après « Accepter » (ou choix « Paramétrer »).
| Les événements (public/js/analytics.js, fonction dckTrack) ne transportent
| jamais de donnée personnelle : type de demande, famille d'offre,
| emplacement du bouton, nom de la solution.
*/

$gtm = strtoupper(trim((string) env('GTM_CONTAINER_ID', 'GTM-KR238HPC')));
$ga4 = trim((string) env('GA4_MEASUREMENT_ID', ''));
$pixel = trim((string) env('META_PIXEL_ID', ''));

return [

    // Conteneur Google Tag Manager (GA4, pixel Meta et futures balises se règlent
    // dans GTM, pas dans le code). Vide (GTM_CONTAINER_ID=) : GTM désactivé.
    'gtm_container_id' => preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm) ? $gtm : '',

    // Chargement direct de GA4 / du pixel, utilisé seulement SANS conteneur GTM
    // (avec GTM, ces balises se configurent dans GTM pour éviter un double comptage).
    // Ex. G-XXXXXXXXXX (format vérifié : sinon ignoré).
    'ga4_measurement_id' => preg_match('/^G-[A-Z0-9]{4,20}$/', $ga4) ? $ga4 : '',

    // Identifiant numérique du pixel Meta (format vérifié : sinon ignoré).
    'meta_pixel_id' => preg_match('/^\d{6,20}$/', $pixel) ? $pixel : '',

    // Cookie qui mémorise le choix du visiteur, et sa durée (6 mois).
    'consent_cookie' => 'dck_consent',
    'consent_days' => 182,

];
