<?php

namespace App\Support;

/**
 * Suivi analytique (Google Tag Manager) : décide si le suivi s'applique à la
 * requête en cours et donne le type de page transmis au dataLayer.
 * L'administration et ses aperçus ne sont jamais suivis.
 */
class Suivi
{
    public static function conteneur(): string
    {
        return (string) config('analytics.gtm_container_id', '');
    }

    public static function actif(): bool
    {
        $req = request();

        return self::conteneur() !== '' && ! ($req && $req->is('admin', 'admin/*'));
    }

    public static function typePage(): string
    {
        $route = request()?->route()?->getName() ?? '';

        return match (true) {
            $route === 'landingpage.index' => 'accueil',
            $route === 'ressources.show' => 'article',
            $route === 'ressources.index' => 'ressources',
            $route === 'actualites.show' => 'actualite',
            $route === 'actualites.index' => 'actualites',
            $route === 'services.offres' => 'offres',
            str_starts_with($route, 'cga.') || $route === 'services.cga' => 'cga',
            str_starts_with($route, 'services.') => 'service',
            str_starts_with($route, 'legal') || in_array(request()?->path(), ['mentions-legales', 'cgu', 'cgv', 'politique-de-confidentialite'], true) => 'legal',
            $route === '' => 'erreur',
            default => 'autre',
        };
    }
}
