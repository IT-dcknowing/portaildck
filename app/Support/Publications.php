<?php

namespace App\Support;

use App\Models\Publication;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

/**
 * Publications du back-office côté public : articles ajoutés à /ressources,
 * actualités ajoutées à /actualites, données SEO et sitemaps.
 *
 * Les contenus existants (fichiers Markdown, config/actualites.php) restent
 * prioritaires : un slug déjà pris par eux n'est jamais servi depuis la base.
 */
class Publications
{
    /** Publications visibles d'un type (vide si la table n'existe pas encore). */
    public static function visibles(string $type): Collection
    {
        try {
            return Publication::with('image')->deType($type)->visibles()->orderByDesc('publie_le')->orderByDesc('id')->get();
        } catch (Throwable) {
            return collect();
        }
    }

    /** Publication visible par slug, ou null (brouillon, programmée, archivée, supprimée : null). */
    public static function trouver(string $type, string $slug): ?Publication
    {
        try {
            return Publication::with(['image', 'imageSociale'])->deType($type)->visibles()->where('slug', $slug)->first();
        } catch (Throwable) {
            return null;
        }
    }

    // ─── Slugs ──────────────────────────────────────────────────────────────

    /** Slugs déjà utilisés par les contenus existants (hors base) pour ce type. */
    public static function slugsReserves(string $type): array
    {
        if ($type === 'article') {
            return Ressources::articles()->pluck('slug')->all();
        }

        return collect(config('actualites', []))->pluck('slug')->filter()->all();
    }

    /** Message d'erreur si le slug est indisponible, sinon null. */
    public static function erreurSlug(string $type, string $slug, ?int $ignorer = null): ?string
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return 'Le slug ne peut contenir que des lettres minuscules sans accent, des chiffres et des tirets.';
        }
        if (in_array($slug, self::slugsReserves($type), true)) {
            return $type === 'article'
                ? 'Ce slug est déjà utilisé par un article existant du centre de ressources.'
                : 'Ce slug est déjà utilisé par une actualité existante du site.';
        }
        $pris = Publication::withTrashed()->deType($type)->where('slug', $slug)
            ->when($ignorer, fn ($q) => $q->where('id', '!=', $ignorer))->exists();

        return $pris ? 'Ce slug est déjà utilisé par une autre publication.' : null;
    }

    /** Slug libre dérivé d'un titre (suffixe -2, -3… si besoin). */
    public static function slugLibre(string $type, string $titre, ?int $ignorer = null): string
    {
        $base = Str::limit(Str::slug($titre), 150, '') ?: 'publication';
        $base = trim($base, '-');
        $slug = $base;
        for ($i = 2; self::erreurSlug($type, $slug, $ignorer) !== null && $i < 500; $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    // ─── Articles (/ressources) ─────────────────────────────────────────────

    /** Articles visibles au format des articles du centre de ressources (cartes de la liste). */
    public static function articlesPourListe(): Collection
    {
        $reserves = Ressources::articles()->pluck('slug')->all();
        $axes = Ressources::axes();

        return self::visibles('article')
            ->reject(fn (Publication $p) => in_array($p->slug, $reserves, true))
            ->map(fn (Publication $p) => [
                'slug' => $p->slug,
                'titre' => $p->titre,
                'resume' => $p->resume(),
                'axe' => (string) $p->axe,
                'axe_nom' => $axes[$p->axe]['nom'] ?? 'Autres ressources',
                'categorie' => $axes[$p->axe]['nom'] ?? 'Article',
                'expert_auteur' => ['nom' => config('seo.site_name', 'DC-KNOWING')],
                'publie_le' => $p->publie_le->toDateString(),
                'mis_a_jour' => self::dateMiseAJour($p)->toDateString(),
                'url' => Seo::url($p->chemin()),
                'visible' => true,
                'publication' => true,
            ])
            ->values();
    }

    // ─── Actualités (/actualites) ───────────────────────────────────────────

    /** Actualités visibles au format de config/actualites.php (cartes de la liste). */
    public static function actualitesPourListe(): Collection
    {
        $reserves = self::slugsReserves('actualite');

        return self::visibles('actualite')
            ->reject(fn (Publication $p) => in_array($p->slug, $reserves, true))
            ->map(fn (Publication $p) => [
                'slug' => $p->slug,
                'type' => 'actualite',
                'titre' => $p->titre,
                'accroche' => $p->resume(),
                'statut' => 'publie',
                'publie_le' => $p->publie_le->toDateString(),
                'mis_a_jour' => self::dateMiseAJour($p)->toDateString(),
                'date_tri' => $p->publie_le->format('Y-m-d H:i'),
                'affiches' => $p->image ? [['src' => ltrim($p->image->url, '/'), 'alt' => (string) ($p->image_alt ?: $p->image->alt)]] : [],
                'publication' => true,
            ])
            ->values();
    }

    // ─── SEO ────────────────────────────────────────────────────────────────

    public static function dateMiseAJour(Publication $p): \Illuminate\Support\Carbon
    {
        return $p->updated_at && $p->publie_le && $p->updated_at->gt($p->publie_le) ? $p->updated_at : ($p->publie_le ?? $p->updated_at ?? now());
    }

    /** Entrées de sitemap / llms.txt (format de Seo::pagesPubliques). */
    public static function entreesSeo(string $type): Collection
    {
        $reserves = self::slugsReserves($type);

        return self::visibles($type)
            ->reject(fn (Publication $p) => in_array($p->slug, $reserves, true))
            ->map(fn (Publication $p) => [
                'loc' => Seo::url($p->chemin()),
                'lastmod' => self::dateMiseAJour($p)->toDateString(),
                'nom' => $p->titre,
                'description' => $p->resume(300),
                'groupe' => $type === 'article' ? 'ressources' : 'actualites',
            ])
            ->values();
    }

    /** Tableau $seo pour partials.seo.head. */
    public static function seo(Publication $p, bool $apercu = false): array
    {
        $image = $p->imageSociale ?? $p->image;

        return array_filter([
            'title' => $p->titrePage(),
            'description' => Str::limit($p->resume(300), 300),
            'canonical' => Seo::url($p->chemin()),
            'type' => 'article',
            'image' => $image ? $image->urlCanonique() : null,
            'robots' => $apercu ? 'noindex,nofollow' : null,
            'published_time' => $p->publie_le?->toIso8601String(),
            'modified_time' => self::dateMiseAJour($p)->toIso8601String(),
        ]);
    }

    /** Données structurées Article (ressources) ou NewsArticle (actualités). */
    public static function donneesStructurees(Publication $p): array
    {
        $base = Seo::base();
        $url = Seo::url($p->chemin());
        $image = $p->imageSociale ?? $p->image;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => $p->type === 'actualite' ? 'NewsArticle' : 'Article',
            '@id' => $url.'#article',
            'mainEntityOfPage' => $url,
            'headline' => Str::limit($p->titre, 110, ''),
            'description' => $p->resume(300),
            'image' => $image ? [$image->urlCanonique()] : null,
            'datePublished' => $p->publie_le?->toIso8601String(),
            'dateModified' => self::dateMiseAJour($p)->toIso8601String(),
            'author' => ['@id' => $base.'/#organization'],
            'publisher' => ['@id' => $base.'/#organization'],
            'inLanguage' => config('seo.language', 'fr-CI'),
        ]);
    }

    // ─── Rendu ──────────────────────────────────────────────────────────────

    /**
     * Page publique d'une publication. L'aperçu du back-office passe par la même
     * méthode (même gabarit, même assainissement, même CSS isolé) avec un bandeau
     * « Aperçu non publié » et noindex.
     */
    public static function vue(Publication $p, bool $apercu = false): \Illuminate\Contracts\View\View
    {
        [$html, $sommaire] = self::corps($p);
        $donnees = [
            'p' => $p,
            'html' => $html,
            'sommaire' => $sommaire,
            'apercu' => $apercu,
            'seo' => self::seo($p, $apercu),
        ];

        if ($p->type === 'article') {
            return view('ressources.publication', $donnees + ['axe' => $p->axe ? (Ressources::axes()[$p->axe] ?? null) : null]);
        }

        return view('actualites.publication', $donnees);
    }

    /**
     * HTML affiché + sommaire : un identifiant est ajouté aux H2 qui n'en ont pas
     * (ancres du sommaire, comme pour les articles existants).
     *
     * @return array{0: string, 1: list<array{id: string, titre: string}>}
     */
    public static function corps(Publication $p): array
    {
        $html = $p->htmlAffiche();
        $pris = [];
        $sommaire = [];
        $html = preg_replace_callback('#<h2\b([^>]*)>(.*?)</h2>#is', function ($m) use (&$pris, &$sommaire) {
            $titre = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (preg_match('/\bid="([^"]+)"/', $m[1], $id)) {
                $ancre = $id[1];
                $attrs = $m[1];
            } else {
                $base = Str::slug($titre) ?: 'section';
                $ancre = $base;
                for ($i = 2; in_array($ancre, $pris, true); $i++) {
                    $ancre = $base.'-'.$i;
                }
                $attrs = ' id="'.e($ancre).'"'.$m[1];
            }
            $pris[] = $ancre;
            if ($titre !== '') {
                $sommaire[] = ['id' => $ancre, 'titre' => $titre];
            }

            return '<h2'.$attrs.'>'.$m[2].'</h2>';
        }, $html) ?? $html;

        return [$html, $sommaire];
    }
}
