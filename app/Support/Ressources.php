<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Centre de ressources : articles Markdown (en-tête YAML) et experts (config/experts.php).
 *
 * Règles de publication :
 * - expert publié  = nom + fonction + biographie renseignés ;
 * - article publié = statut « publie » ET auteur publié ;
 * - « brouillon » / « a_verifier » / auteur non publié : 404 hors environnement local
 *   (aperçu local avec bandeau et noindex) ;
 * - « archive » : page conservée avec avertissement, noindex, absente des listes.
 */
class Ressources
{
    public const FUSEAU = 'Africa/Abidjan';

    public const STATUTS = [
        'publie'     => 'Publié',
        'brouillon'  => 'Brouillon',
        'a_verifier' => 'À vérifier',
        'archive'    => 'Archivé',
    ];

    /** Ancres réservées aux sections générées par le gabarit. */
    private const ANCRES_RESERVEES = ['a-retenir', 'faq', 'sources', 'pour-aller-plus-loin', 'verification', 'sommaire'];

    // ─── Experts ────────────────────────────────────────────────────────────

    /** Tous les experts déclarés, normalisés (publiés ou non). */
    public static function experts(): Collection
    {
        return collect(config('experts', []))
            ->filter(fn ($e) => is_array($e))
            ->map(function (array $e, $slug) {
                $e = array_merge([
                    'nom' => '', 'fonction' => '', 'qualifications' => [], 'biographie' => '',
                    'photo' => null, 'linkedin' => null, 'domaines' => [], 'mis_a_jour' => null,
                    'organisation' => false, // true : l'auteur est le cabinet lui-même (balisage Organization, pas Person)
                ], $e);
                $e['slug'] = (string) $slug;
                $e['qualifications'] = array_values(array_filter((array) $e['qualifications'], fn ($q) => trim((string) $q) !== ''));
                $e['mis_a_jour'] = self::date($e['mis_a_jour']);
                $e['publie'] = trim((string) $e['nom']) !== ''
                    && trim((string) $e['fonction']) !== ''
                    && trim((string) $e['biographie']) !== '';

                return $e;
            });
    }

    /** Experts publiés (contrat lot 1 : slug, nom, mis_a_jour). */
    public static function expertsPublies(): Collection
    {
        $articles = self::articlesPublies();

        return self::experts()->where('publie', true)->map(function (array $e) use ($articles) {
            // Sans date de profil, on retient la dernière mise à jour de ses articles (auteur ou relecteur).
            $e['mis_a_jour'] ??= $articles->filter(fn ($a) => in_array($e['slug'], [$a['auteur'], $a['relecteur']], true))->max('mis_a_jour');

            return $e;
        })->values();
    }

    public static function trouverExpert(string $slug): ?array
    {
        $e = self::experts()->get($slug);

        return $e && $e['publie'] ? $e : null;
    }

    public static function urlExpert(string $slug): string
    {
        return self::base() . '/experts/' . $slug;
    }

    // ─── Articles ───────────────────────────────────────────────────────────

    /** Tous les articles du dossier (tous statuts), métadonnées seules (corps non rendu). */
    public static function articles(): Collection
    {
        $dossier = config('ressources.dossier', resource_path('content/ressources'));
        if (! is_dir($dossier)) {
            return collect();
        }

        $experts = self::experts();

        return collect(glob(rtrim($dossier, '/') . '/*.md') ?: [])
            ->reject(fn ($f) => Str::startsWith(basename($f), ['_', 'README']))
            ->map(fn ($f) => self::lireFichier($f, $experts))
            ->filter()
            ->unique('slug')
            ->sortByDesc(fn ($a) => $a['mis_a_jour'] . ' ' . $a['titre'])
            ->values();
    }

    /** Articles visibles et listés : statut publie + auteur publié (contrat lot 1). */
    public static function articlesPublies(): Collection
    {
        return self::articles()->where('visible', true)->values();
    }

    /**
     * Article prêt à afficher (corps rendu, sommaire), ou null s'il n'existe pas
     * ou n'est pas consultable dans cet environnement.
     */
    public static function trouverArticle(string $slug): ?array
    {
        $a = self::articles()->firstWhere('slug', $slug);
        if (! $a) {
            return null;
        }
        if (! $a['visible'] && $a['statut'] !== 'archive' && ! self::apercuAutorise()) {
            return null;
        }

        [$a['html'], $a['sommaire']] = self::rendreCorps($a['corps']);
        $a['faq'] = array_map(fn ($q) => $q + ['reponse_html' => self::markdown($q['reponse'])], $a['faq']);

        return $a;
    }

    /** Aperçu des contenus non publiés : uniquement en environnement local. */
    public static function apercuAutorise(): bool
    {
        return app()->environment('local');
    }

    /** Articles publiés regroupés par axe (ordre de config/ressources.php, puis « Autres »). */
    public static function parAxe(?Collection $articles = null): Collection
    {
        $articles ??= self::articlesPublies();
        $axes = collect(self::axes());

        return $axes->map(fn ($axe) => $axe + ['articles' => $articles->where('axe', $axe['slug'])->values()])
            ->push([
                'slug' => 'autres', 'nom' => 'Autres ressources', 'description' => '', 'liens' => [],
                'articles' => $articles->reject(fn ($a) => $axes->has($a['axe']))->values(),
            ])
            ->values();
    }

    /** Axes déclarés (config/ressources.php), liens résolus en URLs. */
    public static function axes(): array
    {
        $axes = [];
        foreach (config('ressources.axes', []) as $slug => $axe) {
            $axes[$slug] = [
                'slug'        => $slug,
                'nom'         => $axe['nom'] ?? $slug,
                'description' => $axe['description'] ?? '',
                'liens'       => self::resoudreLiens($axe['liens'] ?? []),
            ];
        }

        return $axes;
    }

    /**
     * Registre éditorial (§7.3) : URL, thème, auteur, relecteur, sources citées,
     * dernière vérification, prochaine révision, statut, et alertes de contrôle.
     */
    public static function registre(): Collection
    {
        $aujourdhui = now(self::FUSEAU)->toDateString();

        return self::articles()->map(function (array $a) use ($aujourdhui) {
            $alertes = [];
            if (! $a['auteur_publie']) {
                $alertes[] = "auteur « {$a['auteur']} » non publié (nom, fonction ou biographie manquant)";
            }
            if ($a['relecteur'] && ! $a['relecteur_publie']) {
                $alertes[] = "relecteur « {$a['relecteur']} » non publié";
            }
            if ($a['statut'] === 'publie' && empty($a['sources'])) {
                $alertes[] = 'aucune source primaire';
            }
            if ($a['statut'] === 'publie' && ! $a['derniere_verification']) {
                $alertes[] = 'date de dernière vérification manquante';
            }
            if ($a['prochaine_revision'] && $a['prochaine_revision'] < $aujourdhui && $a['statut'] !== 'archive') {
                $alertes[] = "révision dépassée ({$a['prochaine_revision']})";
            }
            if (str_contains($a['titre'] . $a['resume'] . $a['corps'], '[À remplacer]')) {
                $alertes[] = 'texte de remplissage « [À remplacer] » présent';
            }
            $aValider = substr_count($a['titre'] . $a['resume'] . $a['corps'] . json_encode($a['faq'], JSON_UNESCAPED_UNICODE), '[À valider]');
            if ($aValider > 0) {
                $alertes[] = "{$aValider} point(s) « [À valider] » à lever avant publication";
            }

            return [
                'url'                   => $a['url'],
                'fichier'               => $a['fichier'],
                'titre'                 => $a['titre'],
                'theme'                 => $a['axe_nom'],
                'auteur'                => $a['auteur'],
                'relecteur'             => $a['relecteur'],
                'sources'               => collect($a['sources'])->map(fn ($s) => trim(($s['autorite'] ? $s['autorite'] . ' : ' : '') . $s['intitule'] . ($s['reference'] ? ', ' . $s['reference'] : '')))->all(),
                'derniere_verification' => $a['derniere_verification'],
                'prochaine_revision'    => $a['prochaine_revision'],
                'statut'                => $a['statut'],
                'visible'               => $a['visible'],
                'alertes'               => $alertes,
            ];
        });
    }

    // ─── Lecture des fichiers ───────────────────────────────────────────────

    /** Lit un fichier Markdown à en-tête YAML ; null si l'en-tête est absent ou invalide. */
    private static function lireFichier(string $fichier, Collection $experts): ?array
    {
        $texte = str_replace("\r\n", "\n", (string) file_get_contents($fichier));
        if (! preg_match('/\A---\n(.*?)\n---\n?(.*)\z/s', $texte, $m)) {
            return null;
        }
        try {
            $meta = Yaml::parse($m[1], Yaml::PARSE_DATETIME);
        } catch (ParseException $e) {
            report($e);

            return null;
        }
        if (! is_array($meta) || empty($meta['titre'])) {
            return null;
        }

        $slug = Str::slug((string) ($meta['slug'] ?? pathinfo($fichier, PATHINFO_FILENAME)));
        $statut = array_key_exists($meta['statut'] ?? '', self::STATUTS) ? $meta['statut'] : 'brouillon';
        $axes = self::axes();
        $axe = Str::slug((string) ($meta['axe'] ?? ''));
        $auteur = self::slugOuNull($meta['auteur'] ?? null);
        $relecteur = self::slugOuNull($meta['relecteur'] ?? null);
        $expertAuteur = $auteur ? $experts->get($auteur) : null;
        $expertRelecteur = $relecteur ? $experts->get($relecteur) : null;
        $publieLe = self::date($meta['publie_le'] ?? null, true);
        $misAJour = self::date($meta['mis_a_jour'] ?? null, true) ?? $publieLe;

        $a = [
            'fichier'               => basename($fichier),
            'slug'                  => $slug,
            'titre'                 => trim((string) $meta['titre']),
            'resume'                => trim((string) ($meta['resume'] ?? '')),
            'axe'                   => $axe,
            'axe_nom'               => $axes[$axe]['nom'] ?? ($axe !== '' ? $axe : 'Autres ressources'),
            'categorie'             => trim((string) ($meta['categorie'] ?? '')) ?: ($axes[$axe]['nom'] ?? 'Ressource'),
            'auteur'                => $auteur,
            'relecteur'             => $relecteur,
            'expert_auteur'         => $expertAuteur && $expertAuteur['publie'] ? $expertAuteur : null,
            'expert_relecteur'      => $expertRelecteur && $expertRelecteur['publie'] ? $expertRelecteur : null,
            'auteur_publie'         => (bool) ($expertAuteur['publie'] ?? false),
            'relecteur_publie'      => (bool) ($expertRelecteur['publie'] ?? false),
            'publie_le_iso'         => $publieLe,
            'mis_a_jour_iso'        => $misAJour,
            'publie_le'             => $publieLe ? substr($publieLe, 0, 10) : null,
            'mis_a_jour'            => $misAJour ? substr($misAJour, 0, 10) : null,
            'derniere_verification' => self::date($meta['derniere_verification'] ?? null),
            'prochaine_revision'    => self::date($meta['prochaine_revision'] ?? null),
            'statut'                => $statut,
            'remplace_par'          => self::slugOuNull($meta['remplace_par'] ?? null),
            'sources'               => self::sources($meta['sources'] ?? []),
            'a_retenir'             => array_values(array_filter(array_map(fn ($p) => trim((string) $p), (array) ($meta['a_retenir'] ?? [])))),
            'faq'                   => self::faq($meta['faq'] ?? []),
            'liens'                 => self::resoudreLiens((array) ($meta['liens'] ?? [])),
            'image'                 => self::urlAbsolue($meta['image'] ?? null),
            'image_src'             => self::urlAffichage($meta['image'] ?? null),
            'image_alt'             => trim((string) ($meta['image_alt'] ?? '')),
            'corps'                 => trim($m[2]),
            'url'                   => self::base() . '/ressources/' . $slug,
        ];
        $a['visible'] = $statut === 'publie' && $a['auteur_publie'] && $a['publie_le'] !== null;

        return $a;
    }

    private static function sources($sources): array
    {
        return collect(is_array($sources) ? $sources : [])
            ->filter(fn ($s) => is_array($s) && trim((string) ($s['intitule'] ?? '')) !== '')
            ->map(fn ($s) => [
                'intitule'    => trim((string) $s['intitule']),
                'autorite'    => trim((string) ($s['autorite'] ?? '')),
                'reference'   => trim((string) ($s['reference'] ?? '')),
                'url'         => filter_var($s['url'] ?? null, FILTER_VALIDATE_URL) && Str::startsWith($s['url'], ['https://', 'http://']) ? $s['url'] : null,
                'consulte_le' => self::date($s['consulte_le'] ?? null),
            ])->values()->all();
    }

    private static function faq($faq): array
    {
        return collect(is_array($faq) ? $faq : [])
            ->filter(fn ($q) => is_array($q) && trim((string) ($q['question'] ?? '')) !== '' && trim((string) ($q['reponse'] ?? '')) !== '')
            ->map(fn ($q) => ['question' => trim((string) $q['question']), 'reponse' => trim((string) $q['reponse'])])
            ->values()->all();
    }

    /** Liens `{libelle, route|url}` → `{libelle, url, externe}` ; les liens invalides sont ignorés. */
    private static function resoudreLiens(array $liens): array
    {
        return collect($liens)->map(function ($l) {
            if (! is_array($l) || trim((string) ($l['libelle'] ?? '')) === '') {
                return null;
            }
            if (! empty($l['route'])) {
                if (! \Illuminate\Support\Facades\Route::has($l['route'])) {
                    return null;
                }
                $url = route($l['route']);
            } elseif (! empty($l['url']) && Str::startsWith($l['url'], '/')) {
                $url = url($l['url']);
            } elseif (! empty($l['url']) && Str::startsWith($l['url'], 'https://')) {
                $url = $l['url'];
            } else {
                return null;
            }

            return ['libelle' => trim($l['libelle']), 'url' => $url, 'externe' => ! Str::startsWith($url, url('/'))];
        })->filter()->values()->all();
    }

    // ─── Rendu Markdown ─────────────────────────────────────────────────────

    private static function convertisseur(): MarkdownConverter
    {
        $env = new Environment([
            'html_input'         => 'escape',  // pas de HTML brut dans les articles
            'allow_unsafe_links' => false,
        ]);
        $env->addExtension(new CommonMarkCoreExtension());
        $env->addExtension(new GithubFlavoredMarkdownExtension()); // tableaux, listes de tâches…

        return new MarkdownConverter($env);
    }

    public static function markdown(string $texte): string
    {
        return trim((string) self::convertisseur()->convert($texte));
    }

    /**
     * Rend le corps : H1 ramenés en H2, ids stables (slug du titre) sur H2/H3,
     * chaque H2 et son contenu regroupés dans une <section>. Renvoie [html, sommaire].
     */
    private static function rendreCorps(string $markdown): array
    {
        $html = self::markdown($markdown);
        if ($html === '') {
            return ['', []];
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="racine">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $racine = $doc->getElementById('racine') ?? $doc->documentElement;

        foreach (iterator_to_array((new DOMXPath($doc))->query('.//h1', $racine)) as $h1) {
            $h2 = $doc->createElement('h2');
            while ($h1->firstChild) {
                $h2->appendChild($h1->firstChild);
            }
            $h1->parentNode->replaceChild($h2, $h1);
        }

        $pris = self::ANCRES_RESERVEES;
        $sommaire = [];
        foreach (iterator_to_array((new DOMXPath($doc))->query('.//h2|.//h3', $racine)) as $h) {
            $id = self::ancre(trim($h->textContent), $pris);
            $h->setAttribute('id', $id);
            if ($h->nodeName === 'h2' && $h->parentNode === $racine) {
                $sommaire[] = ['id' => $id, 'titre' => trim($h->textContent)];
            }
        }

        // Regroupement en sections : le contenu avant le premier H2 reste hors section.
        $sortie = '';
        $section = null;
        foreach (iterator_to_array($racine->childNodes) as $noeud) {
            if ($noeud instanceof DOMElement && $noeud->nodeName === 'h2') {
                if ($section) {
                    $sortie .= $doc->saveHTML($section) . "\n";
                }
                $section = $doc->createElement('section');
                $section->setAttribute('aria-labelledby', $noeud->getAttribute('id'));
            }
            if ($section) {
                $section->appendChild($noeud);
            } else {
                $sortie .= $doc->saveHTML($noeud);
            }
        }
        if ($section) {
            $sortie .= $doc->saveHTML($section) . "\n";
        }

        return [trim($sortie), $sommaire];
    }

    private static function ancre(string $titre, array &$pris): string
    {
        $base = Str::slug($titre) ?: 'section';
        $id = $base;
        for ($i = 2; in_array($id, $pris, true); $i++) {
            $id = $base . '-' . $i;
        }
        $pris[] = $id;

        return $id;
    }

    // ─── Utilitaires ────────────────────────────────────────────────────────

    public static function base(): string
    {
        return rtrim((string) config('seo.base_url', 'https://portaildck.dc-knowing.com'), '/');
    }

    /** Chemin public (images/…) ou URL https → URL absolue ; sinon null. */
    public static function urlAbsolue($chemin): ?string
    {
        $chemin = trim((string) $chemin);
        if ($chemin === '') {
            return null;
        }
        if (Str::startsWith($chemin, 'https://')) {
            return $chemin;
        }

        return self::base() . '/' . ltrim($chemin, '/');
    }

    /** URL pour l'affichage (servie par l'hôte courant si le chemin est local). */
    public static function urlAffichage($chemin): ?string
    {
        $chemin = trim((string) $chemin);
        if ($chemin === '') {
            return null;
        }

        return Str::startsWith($chemin, 'https://') ? $chemin : asset(ltrim($chemin, '/'));
    }

    /**
     * Normalise une date YAML (chaîne, timestamp ou DateTime) au fuseau d'Abidjan.
     * Date seule → « AAAA-MM-JJ » ; avec $heure et une heure fournie → ISO 8601 (+00:00).
     */
    public static function date($valeur, bool $heure = false): ?string
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }
        try {
            if ($valeur instanceof \DateTimeInterface) {
                $c = Carbon::instance($valeur)->setTimezone(self::FUSEAU);
                $avecHeure = $c->format('H:i:s') !== '00:00:00';
            } elseif (is_int($valeur)) {
                $c = Carbon::createFromTimestamp($valeur, self::FUSEAU);
                $avecHeure = $c->format('H:i:s') !== '00:00:00';
            } else {
                $valeur = trim((string) $valeur);
                $c = Carbon::parse($valeur, self::FUSEAU);
                $avecHeure = strlen($valeur) > 10;
            }
        } catch (\Throwable) {
            return null;
        }

        return $heure && $avecHeure ? $c->toIso8601String() : $c->toDateString();
    }

    /** « 27 novembre 2026 » */
    public static function dateLongue(?string $iso): string
    {
        if (! $iso) {
            return '';
        }
        $d = Carbon::parse($iso, self::FUSEAU)->locale('fr');

        return ($d->day === 1 ? '1er' : $d->day) . ' ' . $d->translatedFormat('F Y');
    }

    private static function slugOuNull($valeur): ?string
    {
        $s = Str::slug((string) $valeur);

        return $s !== '' ? $s : null;
    }
}
