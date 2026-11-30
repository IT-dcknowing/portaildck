<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Lot 1 — fondations techniques SEO / GEO : <head>, JSON-LD, robots.txt,
 * sitemaps, llms.txt, 404, en-têtes de sécurité, IndexNow.
 */
class SeoTechnicalTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://portaildck.dc-knowing.com';

    protected function setUp(): void
    {
        parent::setUp();
        // Événement « à venir » : page publique stable quel que soit le jour du test.
        $this->travelTo(Carbon::parse('2026-12-01 09:00', 'Africa/Abidjan'));
        // Ces tests portent sur les pages du portail : le contenu réel du centre de ressources est isolé.
        config(['ressources.dossier' => sys_get_temp_dir() . '/dck-ressources-inexistant', 'experts' => []]);
    }

    public static function pages(): array
    {
        return [
            'accueil'      => ['/', self::BASE . '/'],
            'offres'       => ['/nos-offres', self::BASE . '/nos-offres'],
            'cga'          => ['/cga', self::BASE . '/cga'],
            'formation'    => ['/formation', self::BASE . '/formation'],
            'creation'     => ['/creation', self::BASE . '/creation'],
            'modification' => ['/modification', self::BASE . '/modification'],
            'radiation'    => ['/radiation', self::BASE . '/radiation'],
            'juridique'    => ['/juridique', self::BASE . '/juridique'],
            'actualites'   => ['/actualites', self::BASE . '/actualites'],
            'evenement'    => ['/actualites/journees-portes-ouvertes-2026', self::BASE . '/actualites/journees-portes-ouvertes-2026'],
        ];
    }

    /** Balises du <head> d'une page : title, description, canonical, robots, og, twitter, JSON-LD. */
    private function lireHead(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        $head = substr($html, 0, (int) strpos($html, '</head>'));

        preg_match_all('#<title>(.*?)</title>#s', $head, $titles);
        preg_match_all('#<meta name="description" content="([^"]*)"#', $head, $descs);
        preg_match_all('#<link rel="canonical" href="([^"]*)"#', $head, $canon);
        preg_match_all('#<meta property="(og:[a-z_]+)" content="([^"]*)"#', $head, $og);
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $head, $ld);
        preg_match('#<meta name="robots" content="([^"]*)"#', $head, $robots);

        return [
            'html'        => $html,
            'head'        => $head,
            'titles'      => array_map(fn ($t) => html_entity_decode($t, ENT_QUOTES | ENT_HTML5), $titles[1]),
            'descriptions' => array_map(fn ($d) => html_entity_decode($d, ENT_QUOTES | ENT_HTML5), $descs[1]),
            'canonicals'  => $canon[1],
            'og'          => array_combine($og[1], $og[2]),
            'jsonld'      => $ld[1],
            'robots'      => $robots[1] ?? null,
        ];
    }

    #[DataProvider('pages')]
    public function test_chaque_page_publique_a_un_head_seo_complet(string $url, string $canonical): void
    {
        $h = $this->lireHead($url);

        $this->assertStringContainsString('<html lang="fr-CI">', $h['html']);
        $this->assertCount(1, $h['titles'], "Un seul <title> attendu sur {$url}.");
        $this->assertStringEndsWith('| DC-KNOWING', $h['titles'][0]);
        $this->assertLessThanOrEqual(62, mb_strlen($h['titles'][0]), "Titre trop long sur {$url}.");
        $this->assertCount(1, $h['descriptions'], "Une seule meta description attendue sur {$url}.");
        $this->assertGreaterThanOrEqual(100, mb_strlen($h['descriptions'][0]));
        $this->assertLessThanOrEqual(160, mb_strlen($h['descriptions'][0]));
        $this->assertSame([$canonical], $h['canonicals']);
        $this->assertSame('index,follow,max-image-preview:large', $h['robots']);
        $this->assertStringNotContainsString('name="keywords"', $h['head']);

        foreach (['og:type', 'og:title', 'og:description', 'og:url', 'og:image', 'og:site_name', 'og:locale'] as $p) {
            $this->assertArrayHasKey($p, $h['og'], "{$p} manquant sur {$url}.");
        }
        $this->assertSame($canonical, $h['og']['og:url']);
        $this->assertSame('fr_CI', $h['og']['og:locale']);
        $this->assertSame('DC-KNOWING', $h['og']['og:site_name']);
        $this->assertStringStartsWith(self::BASE . '/', $h['og']['og:image']);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $h['head']);

        // JSON-LD global : Organization (ProfessionalService) + WebSite, JSON valide.
        $this->assertCount(1, $h['jsonld']);
        $data = json_decode($h['jsonld'][0], true, 512, JSON_THROW_ON_ERROR);
        $noeuds = collect($data['@graph'])->keyBy('@id');
        $org = $noeuds[self::BASE . '/#organization'];
        $this->assertSame('ProfessionalService', $org['@type']);
        $this->assertSame('DC-KNOWING', $org['name']);
        $this->assertSame(self::BASE . '/', $org['url']);
        $this->assertSame(self::BASE . '/images/logo-dc-knowing-noir.png', $org['logo']['url']);
        $this->assertSame('Cocody Riviera 2, Collège André Malraux', $org['address']['streetAddress']);
        $this->assertSame('CI', $org['address']['addressCountry']);
        $this->assertSame('infos@dc-knowing.com', $org['email']);
        $this->assertArrayNotHasKey('sameAs', $org, 'Aucun profil social tant que la liste est vide.');
        $site = $noeuds[self::BASE . '/#website'];
        $this->assertSame('WebSite', $site['@type']);
        $this->assertSame('fr-CI', $site['inLanguage']);
        $this->assertSame(self::BASE . '/#organization', $site['publisher']['@id']);
    }

    public function test_titres_et_descriptions_sont_uniques(): void
    {
        $titres = $descriptions = [];
        foreach (self::pages() as [$url]) {
            $h = $this->lireHead($url);
            $titres[$url] = $h['titles'][0];
            $descriptions[$url] = $h['descriptions'][0];
        }

        $this->assertSame(count($titres), count(array_unique($titres)), 'Titres en double : ' . json_encode($titres, JSON_UNESCAPED_UNICODE));
        $this->assertSame(count($descriptions), count(array_unique($descriptions)));
    }

    public function test_registre_des_pages_respecte_les_longueurs(): void
    {
        foreach (config('seo.pages') as $route => $p) {
            $this->assertTrue(Route::has($route), "Route inconnue : {$route}");
            $this->assertStringEndsWith(' | DC-KNOWING', $p['title']);
            $this->assertLessThanOrEqual(60, mb_strlen($p['title']), $route);
            $this->assertGreaterThanOrEqual(120, mb_strlen($p['description']), $route);
            $this->assertLessThanOrEqual(160, mb_strlen($p['description']), $route);
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $p['lastmod']);
        }
    }

    public function test_la_page_evenement_utilise_ses_propres_metadonnees(): void
    {
        $h = $this->lireHead('/actualites/journees-portes-ouvertes-2026');

        $this->assertSame('Journées Portes Ouvertes 2026 | DC-KNOWING', $h['titles'][0]);
        $this->assertSame(config('actualites.0.accroche'), $h['descriptions'][0]);
        $this->assertSame(self::BASE . '/images/jpo/affiche-jpo-invitation.webp', $h['og']['og:image']);
    }

    public function test_sameas_et_url_de_base_suivent_la_configuration(): void
    {
        config([
            'seo.base_url' => 'https://exemple.test',
            'seo.organization.same_as' => ['https://www.linkedin.com/company/exemple'],
        ]);

        $h = $this->lireHead('/cga');
        $this->assertSame(['https://exemple.test/cga'], $h['canonicals']);
        $org = json_decode($h['jsonld'][0], true)['@graph'][0];
        $this->assertSame('https://exemple.test/#organization', $org['@id']);
        $this->assertSame(['https://www.linkedin.com/company/exemple'], $org['sameAs']);
    }

    public function test_une_vue_golden_avec_section_title_sans_seo_reste_compatible(): void
    {
        $html = Blade::render(
            "@extends('layouts.golden')\n@section('title', 'Ancien titre & test')\n@section('content')<p>x</p>@endsection"
        );

        $this->assertSame(1, substr_count($html, '<title>'));
        $this->assertStringContainsString('<title>Ancien titre &amp; test | DC-KNOWING</title>', $html);
    }

    // ── robots.txt ─────────────────────────────────────────────────────

    public function test_robots_txt_ouvre_les_robots_de_recherche_et_ia(): void
    {
        $r = $this->get('/robots.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $r->headers->get('Content-Type'));
        $txt = $r->getContent();

        $this->assertStringContainsString(
            "User-agent: Googlebot\nUser-agent: Bingbot\nUser-agent: OAI-SearchBot\nUser-agent: PerplexityBot\nUser-agent: Claude-SearchBot\nUser-agent: Claude-User\nAllow: /\nDisallow: /api/",
            $txt
        );
        $this->assertStringContainsString("User-agent: *\nAllow: /\nDisallow: /api/", $txt);
        $this->assertStringContainsString('Sitemap: ' . self::BASE . '/sitemap_index.xml', $txt);
        // Statu quo par défaut : robots d'entraînement autorisés.
        $this->assertStringContainsString("User-agent: CCBot\nAllow: /\nDisallow: /api/", $txt);
        $this->assertStringContainsString('DCK_AI_TRAINING=allow', $txt);
        $this->assertFileDoesNotExist(public_path('robots.txt'), 'Un robots.txt statique masquerait la route.');
    }

    public function test_robots_txt_bascule_dck_ai_training(): void
    {
        putenv('DCK_AI_TRAINING=disallow');
        try {
            config(['seo' => require config_path('seo.php')]);
        } finally {
            putenv('DCK_AI_TRAINING');
        }

        $txt = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString(
            "User-agent: GPTBot\nUser-agent: ClaudeBot\nUser-agent: Google-Extended\nUser-agent: CCBot\nDisallow: /\n",
            $txt
        );
        // Les robots de recherche restent ouverts.
        $this->assertStringContainsString("User-agent: Claude-User\nAllow: /", $txt);
    }

    // ── Sitemaps ───────────────────────────────────────────────────────

    private function lireXml(string $url): \SimpleXMLElement
    {
        $r = $this->get($url)->assertOk();
        $this->assertStringStartsWith('application/xml', $r->headers->get('Content-Type'));
        $xml = simplexml_load_string($r->getContent());
        $this->assertNotFalse($xml, "{$url} n'est pas un XML valide.");
        $this->assertContains('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->getDocNamespaces());

        return $xml;
    }

    public function test_sitemap_index_reference_les_sitemaps(): void
    {
        $xml = $this->lireXml('/sitemap_index.xml');
        $this->assertSame('sitemapindex', $xml->getName());
        $locs = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));
        $this->assertSame([self::BASE . '/sitemap-pages.xml', self::BASE . '/sitemap-ressources.xml'], $locs);
    }

    public function test_sitemap_pages_liste_les_pages_publiques_indexables(): void
    {
        $xml = $this->lireXml('/sitemap-pages.xml');
        $this->assertSame('urlset', $xml->getName());
        $urls = [];
        foreach ($xml->children() as $u) {
            $urls[(string) $u->loc] = (string) $u->lastmod;
        }

        $attendues = array_column(self::pages(), 1);
        $this->assertEqualsCanonicalizing($attendues, array_keys($urls));
        foreach ($urls as $loc => $lastmod) {
            $this->assertStringStartsWith(self::BASE . '/', $loc, 'URL hors de l\'hôte canonique.');
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $lastmod);
            // Chaque URL répond 200 et n'est pas en noindex.
            $html = $this->get(substr($loc, strlen(self::BASE)) ?: '/')->assertOk()->getContent();
            $this->assertStringNotContainsString('noindex', substr($html, 0, (int) strpos($html, '</head>')));
        }
    }

    public function test_sitemap_ressources_est_valide_meme_vide(): void
    {
        $xml = $this->lireXml('/sitemap-ressources.xml');
        $this->assertSame('urlset', $xml->getName());
        foreach ($xml->children() as $u) {
            $this->assertStringStartsWith(self::BASE . '/', (string) $u->loc);
        }
    }

    // ── llms.txt ───────────────────────────────────────────────────────

    public function test_llms_txt(): void
    {
        $r = $this->get('/llms.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $r->headers->get('Content-Type'));
        $this->assertStringContainsString('charset=utf-8', strtolower($r->headers->get('Content-Type')));
        $txt = $r->getContent();

        $this->assertStringStartsWith("# DC-KNOWING\n\n> ", $txt);
        $this->assertStringContainsString('## Portail', $txt);
        $this->assertStringContainsString('[Centre de Gestion Agréé (CGA)](' . self::BASE . '/cga)', $txt);
        $this->assertStringContainsString('## Actualités et événements', $txt);
        $this->assertStringContainsString('(' . self::BASE . '/actualites/journees-portes-ouvertes-2026)', $txt);
        $this->assertStringContainsString('[RH Flow](https://rhflow.dc-knowing.com/)', $txt);
        $this->assertStringContainsString('infos@dc-knowing.com', $txt);
        // Domaines Flow inconnus : jamais inventés.
        $this->assertDoesNotMatchRegularExpression('#https?://(?!portaildck\.dc-knowing\.com|rhflow\.dc-knowing\.com)#', $txt);
    }

    // ── 404 ────────────────────────────────────────────────────────────

    public function test_page_404_utile_et_non_indexable(): void
    {
        $r = $this->get('/page-qui-n-existe-pas')->assertNotFound();
        $html = $r->getContent();

        $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
        $this->assertStringNotContainsString('rel="canonical"', $html);
        $this->assertSame(1, substr_count($html, '<title>'));
        $this->assertStringContainsString('Page introuvable', $html);
        $this->assertStringContainsString('href="' . url('/') . '"', $html);
        $this->assertStringContainsString('href="' . route('actualites.index') . '"', $html);
        $this->assertStringContainsString('href="' . route('services.offres') . '"', $html);
        $this->assertStringContainsString('#contact"', $html);
        $this->assertStringContainsString('dck-band-dark', $html);

        // Un événement inconnu renvoie aussi la 404 utile.
        $this->get('/actualites/inconnu')->assertNotFound()->assertSee('noindex,follow', false);
    }

    // ── En-têtes ───────────────────────────────────────────────────────

    public function test_en_tetes_de_securite(): void
    {
        foreach (['/', '/cga', '/robots.txt', '/page-qui-n-existe-pas'] as $url) {
            $r = $this->get($url);
            $r->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeaderMissing('Content-Security-Policy')
                ->assertHeaderMissing('Strict-Transport-Security');
            $this->assertStringContainsString('camera=()', $r->headers->get('Permissions-Policy'));
            $this->assertStringContainsString('microphone=()', $r->headers->get('Permissions-Policy'));
            $this->assertStringContainsString('geolocation=()', $r->headers->get('Permissions-Policy'));
        }
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_hsts_uniquement_en_production_https(): void
    {
        $this->app['env'] = 'production';

        $this->get('http://localhost/cga')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/cga')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_les_reponses_api_sont_en_noindex(): void
    {
        $this->get('/api/chat')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/api/callback')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    // ── IndexNow ───────────────────────────────────────────────────────

    public function test_fichier_de_cle_indexnow(): void
    {
        config(['seo.indexnow.key' => null]);
        $this->get('/abcdef1234567890.txt')->assertNotFound();

        config(['seo.indexnow.key' => 'abcdef1234567890']);
        $r = $this->get('/abcdef1234567890.txt')->assertOk();
        $this->assertSame('abcdef1234567890', $r->getContent());
        $this->assertStringStartsWith('text/plain', $r->headers->get('Content-Type'));
        $this->get('/autrecle12345678.txt')->assertNotFound();
    }

    public function test_commande_indexnow_sans_cle_ne_notifie_rien(): void
    {
        Http::fake();
        config(['seo.indexnow.key' => null]);

        $this->artisan('seo:indexnow')->assertFailed();
        Http::assertNothingSent();
    }

    public function test_commande_indexnow_notifie_tout_le_sitemap(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);
        config(['seo.indexnow.key' => 'abcdef1234567890']);

        $this->artisan('seo:indexnow')->assertSuccessful();

        Http::assertSent(function (HttpRequest $req) {
            $d = $req->data();

            return $req->url() === 'https://api.indexnow.org/indexnow'
                && $req->method() === 'POST'
                && $d['host'] === 'portaildck.dc-knowing.com'
                && $d['key'] === 'abcdef1234567890'
                && $d['keyLocation'] === self::BASE . '/abcdef1234567890.txt'
                && in_array(self::BASE . '/', $d['urlList'], true)
                && in_array(self::BASE . '/actualites/journees-portes-ouvertes-2026', $d['urlList'], true)
                && count($d['urlList']) === count(self::pages());
        });
    }

    public function test_commande_indexnow_avec_url_choisies(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
        config(['seo.indexnow.key' => 'abcdef1234567890']);

        $this->artisan('seo:indexnow', ['url' => ['/cga', self::BASE . '/formation']])->assertSuccessful();
        Http::assertSent(fn (HttpRequest $req) => $req->data()['urlList'] === [self::BASE . '/cga', self::BASE . '/formation']);

        // Une URL d'un autre hôte est refusée sans appel réseau.
        Http::fake();
        $this->artisan('seo:indexnow', ['url' => ['https://autre-site.test/page']])->assertFailed();
    }
}
