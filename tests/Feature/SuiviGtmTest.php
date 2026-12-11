<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Google Tag Manager : présent une seule fois sur chaque page publique, jamais dans /admin. */
class SuiviGtmTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['/', '/cga', '/cga/inscription', '/formation', '/creation', '/modification', '/radiation',
        '/nos-offres', '/actualites', '/ressources', '/mentions-legales', '/politique-de-confidentialite'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['analytics.gtm_container_id' => 'GTM-KR238HPC']);
    }

    public function test_gtm_une_seule_fois_sur_chaque_page_publique(): void
    {
        foreach (self::PAGES as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, "'dataLayer','GTM-KR238HPC'"), "Snippet GTM sur {$url}");
            $this->assertSame(1, substr_count($html, 'ns.html?id=GTM-KR238HPC'), "noscript GTM sur {$url}");
            // Snippet dans le <head>, noscript juste après <body>.
            $this->assertLessThan(strpos($html, '</head>'), strpos($html, 'gtm.js?id='), "GTM dans le head de {$url}");
            $this->assertGreaterThan(strpos($html, '<body'), strpos($html, 'ns.html?id='), "noscript après body sur {$url}");
        }
    }

    public function test_consentement_refuse_par_defaut_et_page_view(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString("gtag('consent', 'default'", $html);
        $this->assertStringContainsString("analytics_storage: 'denied'", $html);
        $this->assertStringContainsString('"event":"page_view","page_type":"accueil","page_path":"/"', $html);
        // Le bandeau de consentement est proposé quand GTM est actif.
        $this->assertStringContainsString('id="dck-consent"', $html);
        $this->assertStringContainsString('"gtm":"GTM-KR238HPC"', $html);
    }

    public function test_page_article_typee_pour_article_view(): void
    {
        $slug = 'cloture-comptes-syscohada-liasse-fiscale-pme';
        $html = $this->get('/ressources/'.$slug)->assertOk()->getContent();
        $this->assertStringContainsString('"page_type":"article"', $html);
    }

    public function test_administration_jamais_suivie(): void
    {
        $this->get('/admin/connexion')->assertOk()->assertDontSee('googletagmanager.com', false)->assertDontSee('analytics.js', false);

        $admin = User::create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'admin']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('googletagmanager.com', false);
    }

    public function test_gtm_desactivable(): void
    {
        config(['analytics.gtm_container_id' => '']);
        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com', false);
    }

    public function test_aucune_donnee_personnelle_dans_les_evenements_js(): void
    {
        $js = file_get_contents(public_path('js/analytics.js'));
        foreach (['generate_lead', 'whatsapp_click', 'phone_click', 'email_click', 'cta_click', 'article_view', 'demo_request'] as $evt) {
            $this->assertStringContainsString("'{$evt}'", $js, "Événement {$evt} prévu");
        }
        // Liste blanche des paramètres : pas de nom, e-mail, téléphone, société.
        preg_match('/var ALLOWED = \{(.*?)\};/s', $js, $m);
        foreach (['nom', 'email', 'telephone', 'phone', 'entreprise', 'name'] as $interdit) {
            $this->assertDoesNotMatchRegularExpression('/\b'.$interdit.'\s*:/', $m[1]);
        }
    }
}
