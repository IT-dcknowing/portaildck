<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Métadonnées SEO du portail : résolution du <head>, graphe JSON-LD global,
 * liste des URL publiques (sitemaps, llms.txt, IndexNow).
 * Source : config/seo.php.
 */
class Seo
{
    /** Hôte canonique sans slash final. */
    public static function base(): string
    {
        return rtrim((string) config('seo.base_url', 'https://portaildck.dc-knowing.com'), '/');
    }

    /** URL absolue sur l'hôte canonique (« / » → « https://hote/ »). */
    public static function url(string $path = '/'): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return self::base() . '/' . ltrim($path, '/');
    }

    /** Entrée du registre pour une route, ou tableau vide. */
    public static function page(?string $route): array
    {
        $pages = config('seo.pages', []);

        return $route && isset($pages[$route]) ? $pages[$route] : [];
    }

    /** Ajoute « | DC-KNOWING » si la marque n'est pas déjà dans le titre. */
    public static function title(string $title): string
    {
        $title = trim($title);

        return str_contains($title, config('seo.site_name', 'DC-KNOWING'))
            ? $title
            : $title . config('seo.title_suffix', ' | DC-KNOWING');
    }

    /**
     * Valeurs finales du <head> : $seo (contrôleur / vue) → registre par nom
     * de route → @section('title') historique → valeurs par défaut.
     * canonical = false : pas de balise canonical (pages d'erreur).
     */
    public static function resolve(array $seo = [], ?string $route = null, ?string $legacyTitle = null): array
    {
        $page = self::page($route);

        $title = $seo['title'] ?? $page['title'] ?? (filled($legacyTitle) ? $legacyTitle : null) ?? config('seo.default_title');
        $canonical = array_key_exists('canonical', $seo)
            ? $seo['canonical']
            : self::url('/' . ltrim(request()->path(), '/'));

        return [
            'title'          => self::title(html_entity_decode((string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'description'    => $seo['description'] ?? $page['description'] ?? config('seo.default_description'),
            'canonical'      => $canonical ?: null,
            'type'           => $seo['type'] ?? 'website',
            'image'          => self::url($seo['image'] ?? $page['image'] ?? config('seo.default_image')),
            'robots'         => $seo['robots'] ?? $page['robots'] ?? config('seo.default_robots', 'index,follow,max-image-preview:large'),
            'published_time' => $seo['published_time'] ?? null,
            'modified_time'  => $seo['modified_time'] ?? null,
        ];
    }

    /** Nœuds Organization (ProfessionalService) + WebSite, émis sur chaque page. */
    public static function graph(): array
    {
        $o = config('seo.organization', []);
        $base = self::base();
        $tels = array_values(array_filter($o['telephones'] ?? []));

        $organisation = array_filter([
            '@type'       => $o['type'] ?? 'Organization',
            '@id'         => $base . '/#organization',
            'name'        => $o['name'] ?? 'DC-KNOWING',
            'legalName'   => $o['legal_name'] ?? null,
            'url'         => $base . '/',
            'description' => $o['description'] ?? null,
            'logo'        => ['@type' => 'ImageObject', 'url' => self::url($o['logo'] ?? 'images/logo-dc-knowing-noir.png')],
            'image'       => self::url($o['logo'] ?? 'images/logo-dc-knowing-noir.png'),
            'email'       => $o['email'] ?? null,
            'telephone'   => $tels[0] ?? null,
            'contactPoint' => array_map(fn ($t) => [
                '@type'             => 'ContactPoint',
                'contactType'       => 'customer service',
                'telephone'         => $t,
                'email'             => $o['email'] ?? null,
                'areaServed'        => 'CI',
                'availableLanguage' => 'fr',
            ], $tels) ?: null,
            'address'     => ! empty($o['address']) ? ['@type' => 'PostalAddress'] + $o['address'] : null,
            'areaServed'  => ['@type' => 'Country', 'name' => "Côte d'Ivoire"],
            'sameAs'      => array_values(array_filter($o['same_as'] ?? [])) ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        $site = [
            '@type'      => 'WebSite',
            '@id'        => $base . '/#website',
            'url'        => $base . '/',
            'name'       => config('seo.site_name', 'DC-KNOWING'),
            'inLanguage' => config('seo.language', 'fr-CI'),
            'publisher'  => ['@id' => $base . '/#organization'],
        ];

        return ['@context' => 'https://schema.org', '@graph' => [$organisation, $site]];
    }

    /**
     * Pages publiques du portail : registre + pages d'actualités.
     * Éléments : ['loc' => URL absolue, 'lastmod' => Y-m-d|null, 'nom', 'description', 'groupe'].
     */
    public static function pagesPubliques(): Collection
    {
        $pages = collect(config('seo.pages', []))
            ->filter(fn ($p, $name) => Route::has($name))
            // Pages en noindex (formulaire d'adhésion, ticket) : jamais listées.
            ->reject(fn ($p) => str_contains((string) ($p['robots'] ?? ''), 'noindex'))
            ->map(fn ($p, $name) => [
                'loc'         => self::url(route($name, [], false)),
                'lastmod'     => $p['lastmod'] ?? null,
                'nom'         => $p['nom'] ?? $p['title'],
                'description' => $p['description'] ?? null,
                'groupe'      => 'portail',
            ])->values();

        $actualites = Route::has('actualites.show')
            ? Actualites::toutes()->map(fn ($a) => [
                'loc'         => self::url(route('actualites.show', $a['slug'], false)),
                'lastmod'     => $a['mis_a_jour'] ?? $a['publie_le'] ?? null,
                'nom'         => self::titreActualite($a),
                'description' => $a['accroche'] ?? null,
                'groupe'      => 'actualites',
            ])
            : collect();

        // Actualités publiées depuis le back-office (après celles de config/actualites.php).
        $publications = Route::has('actualites.show') ? Publications::entreesSeo('actualite') : collect();

        return $pages->concat($actualites)->concat($publications)->values();
    }

    /** Ressources éditoriales (lot Ressources), si la classe existe. Même format. */
    public static function ressourcesPubliees(): Collection
    {
        $classe = 'App\\Support\\Ressources';
        if (! class_exists($classe)) {
            return collect();
        }

        $articles = Route::has('ressources.show')
            ? collect($classe::articlesPublies())->map(fn ($a) => [
                'loc'         => self::url(route('ressources.show', $a['slug'], false)),
                'lastmod'     => $a['mis_a_jour'] ?? null,
                'nom'         => $a['titre'] ?? $a['slug'],
                'description' => $a['resume'] ?? null,
            ])
            : collect();

        $experts = Route::has('experts.show')
            ? collect($classe::expertsPublies())->map(fn ($e) => [
                'loc'         => self::url(route('experts.show', $e['slug'], false)),
                'lastmod'     => $e['mis_a_jour'] ?? null,
                'nom'         => $e['nom'] ?? $e['slug'],
                'description' => null,
            ])
            : collect();

        // Articles publiés depuis le back-office (les articles Markdown restent prioritaires).
        if (Route::has('ressources.show')) {
            $articles = $articles->concat(Publications::entreesSeo('article')->map(fn ($a) => array_diff_key($a, ['groupe' => true])));
        }

        $index = Route::has('ressources.index') && $articles->isNotEmpty()
            ? collect([[
                'loc'         => self::url(route('ressources.index', [], false)),
                'lastmod'     => $articles->pluck('lastmod')->filter()->max(),
                'nom'         => 'Centre de ressources',
                'description' => 'articles publiés par le cabinet.',
            ]])
            : collect();

        return $index->concat($articles)->concat($experts)->values();
    }

    /** Toutes les URL publiques indexables (sitemaps, IndexNow). */
    public static function toutesLesUrl(): Collection
    {
        return self::pagesPubliques()->concat(self::ressourcesPubliees())->pluck('loc')->unique()->values();
    }

    /** Titre d'une actualité : année ajoutée aux événements pour rester unique d'une édition à l'autre. */
    public static function titreActualite(array $a): string
    {
        $titre = $a['titre'];
        $annee = isset($a['debut']) ? substr($a['debut'], 0, 4) : null;

        return ($a['type'] ?? null) === 'evenement' && $annee && ! str_contains($titre, $annee)
            ? "{$titre} {$annee}"
            : $titre;
    }
}
