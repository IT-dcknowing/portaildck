<?php

namespace App\Http\Controllers;

use App\Support\Actualites;
use App\Support\Seo;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * Fichiers d'exploration générés dynamiquement : robots.txt, sitemaps,
 * llms.txt et fichier de clé IndexNow. Hôte : config('seo.base_url').
 */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $cfg = config('seo.robots', []);
        $disallow = $cfg['disallow'] ?? ['/api/'];
        $regles = fn () => array_merge(['Allow: /'], array_map(fn ($d) => "Disallow: {$d}", $disallow));
        $entrainement = ($cfg['ai_training'] ?? 'allow') === 'disallow' ? 'disallow' : 'allow';

        $l = [
            '# robots.txt du portail DC-KNOWING : généré par Laravel (config/seo.php).',
            '# Consigne d\'exploration publique, pas un contrôle d\'accès.',
            '',
            '# Moteurs de recherche et robots de recherche / citation IA : pages publiques ouvertes.',
        ];
        foreach ($cfg['search_bots'] ?? [] as $bot) {
            $l[] = "User-agent: {$bot}";
        }
        array_push($l, ...$regles());

        $l[] = '';
        $l[] = '# Robots d\'entraînement de modèles IA : décision de la direction en attente.';
        $l[] = "# Réglage actuel DCK_AI_TRAINING={$entrainement} (allow = autorisés comme aujourd'hui, disallow = exclus).";
        foreach ($cfg['training_bots'] ?? [] as $bot) {
            $l[] = "User-agent: {$bot}";
        }
        array_push($l, ...($entrainement === 'disallow' ? ['Disallow: /'] : $regles()));

        $l[] = '';
        $l[] = '# Tous les autres robots.';
        $l[] = 'User-agent: *';
        array_push($l, ...$regles());

        $l[] = '';
        $l[] = 'Sitemap: ' . Seo::url('sitemap_index.xml');

        return $this->texte(implode("\n", $l) . "\n");
    }

    public function sitemapIndex(): Response
    {
        $sitemaps = [
            ['loc' => Seo::url('sitemap-pages.xml'), 'lastmod' => Seo::pagesPubliques()->pluck('lastmod')->filter()->max()],
            ['loc' => Seo::url('sitemap-ressources.xml'), 'lastmod' => Seo::ressourcesPubliees()->pluck('lastmod')->filter()->max()],
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($sitemaps as $s) {
            $xml .= '  <sitemap><loc>' . e($s['loc']) . '</loc>'
                . ($s['lastmod'] ? '<lastmod>' . e($s['lastmod']) . '</lastmod>' : '')
                . "</sitemap>\n";
        }

        return $this->xml($xml . "</sitemapindex>\n");
    }

    public function sitemapPages(): Response
    {
        return $this->xml($this->urlset(Seo::pagesPubliques()));
    }

    public function sitemapRessources(): Response
    {
        return $this->xml($this->urlset(Seo::ressourcesPubliees()));
    }

    /** Carte éditoriale concise pour les systèmes qui consultent /llms.txt (cahier des charges §5.3). */
    public function llms(): Response
    {
        $o = config('seo.organization', []);
        $adresse = implode(', ', array_filter([$o['address']['streetAddress'] ?? null, $o['address']['addressLocality'] ?? null, "Côte d'Ivoire"]));
        $ligne = fn (array $p) => "- [{$p['nom']}]({$p['loc']})" . ($p['description'] ? ': ' . $p['description'] : '');

        $l = ['# ' . ($o['name'] ?? 'DC-KNOWING'), '', '> ' . ($o['description'] ?? ''), ''];
        $l[] = 'Coordonnées officielles : ' . $adresse
            . ' · Tél. ' . implode(' / ', $o['telephones'] ?? [])
            . ' · ' . ($o['email'] ?? '');
        $l[] = '';

        $pages = Seo::pagesPubliques();
        $l[] = '## Portail';
        foreach ($pages->where('groupe', 'portail') as $p) {
            $l[] = $ligne($p);
        }

        if ($pages->where('groupe', 'actualites')->isNotEmpty()) {
            $l[] = '';
            $l[] = '## Actualités et événements';
            foreach (Actualites::toutes() as $a) {
                $quand = ($a['type'] ?? null) === 'evenement'
                    ? ' (' . Actualites::datesCourtes($a) . ' ' . substr($a['debut'], 0, 4) . ', ' . $a['adresse'] . ')'
                    : '';
                $l[] = '- [' . Seo::titreActualite($a) . '](' . Seo::url(route('actualites.show', $a['slug'], false)) . '): '
                    . $a['accroche'] . $quand;
            }
            // Actualités publiées depuis le back-office.
            foreach ($pages->where('groupe', 'actualites')->filter(fn ($p) => ! Actualites::trouver(basename($p['loc']))) as $p) {
                $l[] = $ligne($p);
            }
        }

        $flow = config('seo.flow', []);
        if ($flow) {
            $l[] = '';
            $l[] = '## Solutions Flow';
            foreach ($flow as $f) {
                $l[] = "- [{$f['nom']}]({$f['url']}): {$f['description']}";
            }
        }

        $ressources = Seo::ressourcesPubliees();
        if ($ressources->isNotEmpty()) {
            $l[] = '';
            $l[] = '## Ressources de référence';
            foreach ($ressources as $r) {
                $l[] = $ligne($r);
            }
        }

        return $this->texte(implode("\n", $l) . "\n");
    }

    /** Fichier de clé IndexNow : /{clé}.txt contient la clé (rien si la clé n'est pas configurée). */
    public function indexNowKey(string $key): Response
    {
        $attendue = (string) config('seo.indexnow.key');
        abort_unless($attendue !== '' && hash_equals($attendue, $key), 404);

        return $this->texte($attendue);
    }

    private function urlset(Collection $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls->unique('loc') as $u) {
            $xml .= '  <url><loc>' . e($u['loc']) . '</loc>'
                . (! empty($u['lastmod']) ? '<lastmod>' . e($u['lastmod']) . '</lastmod>' : '')
                . "</url>\n";
        }

        return $xml . "</urlset>\n";
    }

    private function xml(string $contenu): Response
    {
        return response($contenu, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function texte(string $contenu): Response
    {
        return response($contenu, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
