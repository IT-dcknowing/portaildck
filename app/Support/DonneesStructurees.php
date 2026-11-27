<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * JSON-LD propre aux pages du lot « pages existantes » (émis dans le <body>).
 * L'organisation est seulement référencée par son @id (nœud complet : <head>).
 * Aucun prix, note ni avis : rien qui ne soit visible sur la page.
 */
class DonneesStructurees
{
    public static function baseUrl(): string
    {
        return rtrim((string) config('seo.base_url', 'https://portaildck.dc-knowing.com'), '/');
    }

    /** URL canonique d'une route (hôte canonique, chemin de la route). */
    public static function urlRoute(string $route): string
    {
        $chemin = parse_url(route($route), PHP_URL_PATH) ?: '/';

        return self::baseUrl() . ($chemin === '/' ? '/' : $chemin);
    }

    public static function organisation(): array
    {
        return ['@id' => self::baseUrl() . '/#organization'];
    }

    /**
     * Fil d'Ariane d'une page de service : [[libellé, url absolue], …].
     * Les URL servent au JSON-LD ; le rendu visible utilise les mêmes libellés.
     */
    public static function filAriane(string $route): array
    {
        $page = (config('pages_services', [])[$route] ?? null);
        if (! $page) {
            return [];
        }

        return [
            ['Accueil', self::baseUrl() . '/'],
            ['Services', self::baseUrl() . '/#services'],
            [$page['ariane'], self::urlRoute($route)],
        ];
    }

    public static function breadcrumbList(array $maillons): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($m, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $m[0],
                'item' => $m[1],
            ], $maillons, array_keys($maillons)),
        ];
    }

    /** Nœud Service d'une page (null si la page n'en déclare pas). */
    public static function service(string $route): ?array
    {
        $service = ((config('pages_services', [])[$route] ?? [])['service'] ?? null);
        if (! $service) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service['name'],
            'serviceType' => $service['serviceType'],
            'description' => $service['description'],
            'url' => self::urlRoute($route),
            'provider' => self::organisation(),
            'areaServed' => ['@type' => 'Country', 'name' => "Côte d'Ivoire", 'identifier' => 'CI'],
        ];
    }

    /** Suite Flow (accueil) : ItemList de SoftwareApplication, URL seulement si connue. */
    public static function suiteFlow(): array
    {
        $elements = [];
        foreach (array_values(config('dck.flow', [])) as $i => $flow) {
            $app = [
                '@type' => 'SoftwareApplication',
                // Identifiant stable : sur l'hôte du logiciel s'il est connu, sinon sur le portail.
                '@id' => ! empty($flow['url'])
                    ? rtrim($flow['url'], '/') . '/#software'
                    : self::baseUrl() . '/#software-' . Str::slug($flow['nom']),
                'name' => $flow['nom'],
                'applicationSuite' => 'Suite Flow',
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'description' => $flow['description'],
                'featureList' => $flow['fonctionnalites'],
                'provider' => self::organisation(),
            ];
            if (! empty($flow['url'])) {
                $app['url'] = $flow['url'];
            }
            $elements[] = ['@type' => 'ListItem', 'position' => $i + 1, 'item' => $app];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Suite Flow',
            'itemListElement' => $elements,
        ];
    }
}
