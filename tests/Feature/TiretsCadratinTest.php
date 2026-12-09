<?php

namespace Tests\Feature;

use App\Support\Ressources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Consigne éditoriale du 9 décembre 2026 : aucun tiret cadratin (« — ») sur le site.
 * On utilise la virgule, les deux-points, « · » ou « à » selon la phrase.
 */
class TiretsCadratinTest extends TestCase
{
    use RefreshDatabase;

    public function test_aucune_page_publique_ne_contient_de_tiret_cadratin(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 09:00', 'Africa/Abidjan'));

        $urls = ['/', '/nos-offres', '/cga', '/formation', '/creation', '/modification', '/radiation',
                 '/actualites', '/ressources', '/cga/inscription', '/api/tarifs', '/robots.txt', '/llms.txt', '/sitemap_index.xml', '/page-inexistante'];
        $urls[] = '/actualites/journees-portes-ouvertes-2026';
        foreach (Ressources::articlesPublies() as $article) {
            $urls[] = '/ressources/' . $article['slug'];
        }

        foreach ($urls as $url) {
            $html = $this->get($url)->getContent();
            $this->assertStringNotContainsString('—', $html, "Tiret cadratin trouvé sur {$url}");
        }
    }

    public function test_aucun_fichier_du_site_ne_contient_de_tiret_cadratin(): void
    {
        $dossiers = ['resources/views', 'resources/content', 'resources/prompts', 'Modules/LandingPage/resources/views', 'config', 'app', 'public/js', 'lang'];
        foreach ($dossiers as $dossier) {
            $fichiers = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dossier), \FilesystemIterator::SKIP_DOTS));
            foreach ($fichiers as $f) {
                if ($f->isFile()) {
                    $this->assertStringNotContainsString('—', file_get_contents($f->getPathname()), 'Tiret cadratin dans ' . $f->getPathname());
                }
            }
        }
    }
}
