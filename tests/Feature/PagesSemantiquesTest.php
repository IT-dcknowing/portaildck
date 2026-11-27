<?php

namespace Tests\Feature;

use App\Support\OffresCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Lot 3 SEO : contenu indexable des pages existantes (HTML serveur), liens,
 * titres, fil d'Ariane, données structurées et mesure d'audience consentie.
 * Le chargement effectif des scripts après consentement est vérifié dans le
 * navigateur : tests/Browser/consentement.cjs.
 */
class PagesSemantiquesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'accueil' => ['/'],
            'offres' => ['/nos-offres'],
            'cga' => ['/cga'],
            'formation' => ['/formation'],
            'creation' => ['/creation'],
            'modification' => ['/modification'],
            'radiation' => ['/radiation'],
            'juridique' => ['/juridique'],
        ];
    }

    public static function pagesDeService(): array
    {
        return [
            'cga' => ['/cga', 'services.cga', 'Centre de Gestion Agréé (CGA)'],
            'formation' => ['/formation', 'services.formation', 'Formation professionnelle'],
            'creation' => ['/creation', 'services.creation', "Création d'entreprise"],
            'modification' => ['/modification', 'services.modification', "Modification d'entreprise"],
            'radiation' => ['/radiation', 'services.radiation', "Radiation d'entreprise"],
            'juridique' => ['/juridique', 'services.juridique', 'Services juridiques & corporate'],
        ];
    }

    /** Blocs JSON-LD de la page, décodés (échec si l'un est invalide). */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        return array_map(function ($json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'JSON-LD non décodable : ' . substr($json, 0, 120));

            return $data;
        }, $m[1]);
    }

    private function noeuds(array $blocs, string $type): array
    {
        $trouves = [];
        $parcourir = function ($n) use (&$parcourir, &$trouves, $type) {
            if (! is_array($n)) {
                return;
            }
            if (($n['@type'] ?? null) === $type) {
                $trouves[] = $n;
            }
            foreach ($n as $v) {
                $parcourir($v);
            }
        };
        $parcourir($blocs);

        return $trouves;
    }

    private function texteVisible(string $html): string
    {
        $html = preg_replace('#<(script|style)\b.*?</\1>#s', ' ', $html);

        return html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($html)), ENT_QUOTES | ENT_HTML5);
    }

    // ── Offres rendues côté serveur ──────────────────────────────────────

    public function test_les_offres_sont_dans_le_html_serveur_avec_leurs_prix(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<div class="offres-grid" id="offresGrid"[^>]*>(.*?)<!-- Section Mes Devis -->#s', $html, $grille);
        $this->assertNotEmpty($grille, 'grille #offresGrid introuvable');
        $texte = $this->texteVisible($grille[1]);

        foreach (config('offres_catalogue.offres') as $o) {
            $this->assertStringContainsString($o['nom'], $texte, "offre absente : {$o['nom']}");
            [$valeur, $unite] = OffresCatalogue::prix($o);
            $this->assertStringContainsString($valeur, $texte, "prix absent pour {$o['nom']}");
            if ($unite) {
                $this->assertStringContainsString($unite, $texte);
            }
        }
        $this->assertStringContainsString('Dès 100' . "\u{202F}" . '000', $texte);
        $this->assertStringContainsString('150' . "\u{202F}" . '000 – 500' . "\u{202F}" . '000', $texte);
        $this->assertStringContainsString('Grille tarifaire', $texte);
        $this->assertStringContainsString("openSouscriptionModal('croissance')", $grille[1]);
        // Le JS relit les mêmes données (filtres, souscription, « Mes devis »).
        $this->assertStringContainsString('const DCK_CATALOGUE = {', $html);
    }

    public function test_le_catalogue_reprend_le_miroir_de_l_assistant(): void
    {
        $catalogue = collect(config('offres_catalogue.offres'))->keyBy('id');
        foreach (config('offers') as $o) {
            $this->assertTrue($catalogue->has($o['id']), "offre {$o['id']} absente du catalogue");
            $this->assertSame($o['prixMin'], $catalogue[$o['id']]['prixMin']);
            $this->assertSame($o['prixMax'], $catalogue[$o['id']]['prixMax']);
            $this->assertSame($o['unite'], $catalogue[$o['id']]['unite']);
        }
    }

    // ── Suite Flow et assistant ──────────────────────────────────────────

    public function test_les_cartes_flow_sont_des_liens_reels(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertMatchesRegularExpression('#<a href="https://rhflow\.dc-knowing\.com/" target="_blank" rel="noopener" class="flow-item[^"]*" data-dck-solution="RH Flow">#', $html);
        foreach (['Compta Flow', 'Sell Flow', 'Legal Flow'] as $nom) {
            $this->assertMatchesRegularExpression('#<a href="\#contact" class="flow-item[^"]*" data-dck-demo="flow-[a-z]+" data-dck-solution="' . $nom . '">#', $html, $nom);
        }
        $this->assertSame(3, substr_count($html, '<div class="flow-demo">Demander une démo</div>'));
        $this->assertDoesNotMatchRegularExpression('#<div class="flow-item#', $html);
    }

    public function test_une_url_flow_fournie_remplace_la_demande_de_demo(): void
    {
        config(['dck.flow.compta.url' => 'https://compta.example.test/']);
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString('<a href="https://compta.example.test/" target="_blank" rel="noopener" class="flow-item', $html);
        $this->assertSame(2, substr_count($html, '<div class="flow-demo">Demander une démo</div>'));
    }

    #[DataProvider('pages')]
    public function test_le_menu_solutions_digitales_pointe_vers_de_vraies_destinations(string $url): void
    {
        $html = $this->get($url)->getContent();
        if (! str_contains($html, 'dropdown-menu')) {
            $this->assertStringContainsString('#digital">Solutions digitales</a>', $html);

            return;
        }
        $this->assertStringContainsString('href="https://rhflow.dc-knowing.com/" target="_blank" rel="noopener"', $html);
        $this->assertSame(3, substr_count($html, '— Demander une démo</span>'));
        $this->assertDoesNotMatchRegularExpression('#\#digital"\s+style="text-transform: none#', $html);
    }

    public function test_l_assistant_n_est_plus_annonce_comme_a_venir(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('Fonctionnalité à venir', $html);
        $this->assertStringNotContainsString('Interface de démonstration', $html);
        $this->assertStringContainsString('Assistant DC-KNOWING — réponses indicatives, vérifiées par nos conseillers', $html);
    }

    // ── Navigation ───────────────────────────────────────────────────────

    #[DataProvider('pages')]
    public function test_le_menu_propose_ressources_a_cote_d_actualites(string $url): void
    {
        $html = $this->get($url)->getContent();
        $ressources = url('/ressources');

        $this->assertMatchesRegularExpression('#>Actualités</a></li>\s*<li><a href="' . preg_quote($ressources, '#') . '">Ressources</a></li>#', $html);
        if ($url === '/') {
            $this->assertMatchesRegularExpression('#>Actualités</a>\s*<a href="' . preg_quote($ressources, '#') . '" onclick="closeMobileMenu\(\)">Ressources</a>#', $html);
        }
    }

    #[DataProvider('pages')]
    public function test_pas_de_lien_de_navigation_en_javascript_seul(string $url): void
    {
        $html = $this->get($url)->getContent();

        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringNotContainsString("window.open('", $html);
        $this->assertStringNotContainsString('<a href="#" class="nav-logo">', $html);
    }

    // ── Titres et images ─────────────────────────────────────────────────

    #[DataProvider('pages')]
    public function test_un_seul_h1_et_pas_de_saut_de_niveau(string $url): void
    {
        $html = $this->get($url)->getContent();
        $corps = preg_replace('#<(script|style)\b.*?</\1>#s', '', $html);
        preg_match_all('#<h([1-6])\b#', $corps, $m);

        $this->assertSame(1, count(array_keys($m[1], '1')), "$url doit avoir un seul H1");
        $this->assertSame('1', $m[1][0], "$url : le premier titre doit être le H1");
        $precedent = 0;
        foreach ($m[1] as $niveau) {
            $this->assertLessThanOrEqual($precedent + 1, (int) $niveau, "$url : saut de niveau de titre h$precedent → h$niveau");
            $precedent = (int) $niveau;
        }
    }

    #[DataProvider('pages')]
    public function test_images_dimensionnees_avec_alt_et_sans_lazy_sur_le_haut_de_page(string $url): void
    {
        $html = $this->get($url)->getContent();
        preg_match_all('#<img\b[^>]*>#', $html, $m);

        foreach ($m[0] as $img) {
            $this->assertMatchesRegularExpression('#\swidth="\d+"#', $img, $img);
            $this->assertMatchesRegularExpression('#\sheight="\d+"#', $img, $img);
            $this->assertMatchesRegularExpression('#\salt="#', $img, $img);
            if (str_contains($img, 'nav-logo-mark')) {
                $this->assertStringNotContainsString('loading="lazy"', $img, 'logo du haut de page');
            }
        }
    }

    // ── Fil d'Ariane et données structurées ──────────────────────────────

    #[DataProvider('pagesDeService')]
    public function test_fil_d_ariane_visible_et_breadcrumblist_coherents(string $url, string $route, string $libelle): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        preg_match('#<nav class="dck-breadcrumb[^"]*" aria-label="Fil d\'Ariane">(.*?)</nav>#s', $html, $nav);
        $this->assertNotEmpty($nav, 'fil d\'Ariane visible absent');
        preg_match_all('#<li>(?:<a [^>]*>|<span aria-current="page">)([^<]+)<#', $nav[1], $visibles);
        $visibles = array_map(fn ($t) => html_entity_decode($t, ENT_QUOTES | ENT_HTML5), $visibles[1]);
        $this->assertSame(['Accueil', 'Services', $libelle], $visibles);

        $listes = $this->noeuds($this->jsonLd($html), 'BreadcrumbList');
        $this->assertCount(1, $listes);
        $elements = $listes[0]['itemListElement'];
        $this->assertSame($visibles, array_column($elements, 'name'));
        $this->assertSame([1, 2, 3], array_column($elements, 'position'));
        $base = config('seo.base_url', 'https://portaildck.dc-knowing.com');
        $this->assertSame($base . '/', $elements[0]['item']);
        $this->assertSame($base . parse_url(route($route), PHP_URL_PATH), $elements[2]['item']);
    }

    public function test_fil_d_ariane_de_la_page_des_offres(): void
    {
        $html = $this->get('/nos-offres')->getContent();

        $this->assertStringContainsString('<span aria-current="page">Nos offres</span>', $html);
        $liste = $this->noeuds($this->jsonLd($html), 'BreadcrumbList')[0];
        $this->assertSame(['Accueil', 'Services', 'Nos offres'], array_column($liste['itemListElement'], 'name'));
        $this->assertEmpty($this->noeuds($this->jsonLd($html), 'Service'));
    }

    #[DataProvider('pagesDeService')]
    public function test_noeud_service_conforme_au_contenu_visible(string $url, string $route): void
    {
        $html = $this->get($url)->getContent();
        $services = $this->noeuds($this->jsonLd($html), 'Service');

        $this->assertCount(1, $services);
        $s = $services[0];
        $base = config('seo.base_url', 'https://portaildck.dc-knowing.com');
        $this->assertSame(['@id' => $base . '/#organization'], $s['provider']);
        $this->assertSame('CI', $s['areaServed']['identifier']);
        $this->assertNotEmpty($s['serviceType']);
        $this->assertStringContainsString($s['description'], $this->texteVisible($html), 'description non visible sur la page');
        $this->assertEmpty($this->noeuds($this->jsonLd($html), 'FAQPage'), 'pas de FAQ visible : pas de FAQPage');
    }

    public function test_suite_flow_en_software_application_sans_prix_ni_note(): void
    {
        $html = $this->get('/')->getContent();
        $apps = $this->noeuds($this->jsonLd($html), 'SoftwareApplication');
        $texte = $this->texteVisible($html);

        $this->assertSame(['RH Flow', 'Compta Flow', 'Sell Flow', 'Legal Flow'], array_column($apps, 'name'));
        foreach ($apps as $app) {
            $this->assertSame('Suite Flow', $app['applicationSuite']);
            $this->assertSame('BusinessApplication', $app['applicationCategory']);
            $this->assertSame('Web', $app['operatingSystem']);
            $this->assertStringEndsWith('/#organization', $app['provider']['@id']);
            $this->assertStringContainsString($app['description'], $texte);
            $this->assertNotEmpty($app['featureList']);
        }
        $this->assertSame('https://rhflow.dc-knowing.com/', $apps[0]['url']);
        foreach (array_slice($apps, 1) as $app) {
            $this->assertArrayNotHasKey('url', $app, "{$app['name']} : URL inconnue, non balisée");
        }
    }

    #[DataProvider('pages')]
    public function test_json_ld_decodables_sans_prix_ni_avis(string $url): void
    {
        $html = $this->get($url)->getContent();
        $blocs = $this->jsonLd($html);

        $this->assertNotEmpty($blocs);
        $cles = [];
        array_walk_recursive($blocs, function ($v, $k) use (&$cles) { $cles[] = $k; });
        foreach (['price', 'priceCurrency', 'offers', 'aggregateRating', 'review', 'ratingValue'] as $interdit) {
            $this->assertNotContains($interdit, $cles, "$url : « $interdit » interdit dans le JSON-LD");
        }
    }

    // ── Mesure d'audience et consentement ────────────────────────────────

    #[DataProvider('pages')]
    public function test_aucun_traceur_ni_bandeau_sans_identifiant(string $url): void
    {
        config(['analytics.ga4_measurement_id' => '', 'analytics.meta_pixel_id' => '']);
        $html = $this->get($url)->getContent();

        $this->assertStringNotContainsString('googletagmanager', $html);
        $this->assertStringNotContainsString('fbevents', $html);
        $this->assertStringNotContainsString('id="dck-consent"', $html);
        $this->assertStringNotContainsString('data-dck-consent-open', $html);
        $this->assertStringContainsString('js/analytics.js', $html); // dckTrack() reste disponible
    }

    #[DataProvider('pages')]
    public function test_avec_identifiants_bandeau_et_lien_mais_aucun_script_dans_le_html(string $url): void
    {
        config(['analytics.ga4_measurement_id' => 'G-TEST1234', 'analytics.meta_pixel_id' => '123456789']);
        $html = $this->get($url)->getContent();

        $this->assertStringContainsString('id="dck-consent"', $html);
        foreach (['Accepter', 'Refuser', 'Paramétrer'] as $bouton) {
            $this->assertStringContainsString('>' . $bouton . '</button>', $html);
        }
        $this->assertStringContainsString('data-dck-consent-open>Gestion des cookies</a>', $html);
        // Les scripts tiers ne sont injectés que par js/analytics.js, après consentement.
        $this->assertStringNotContainsString('googletagmanager', $html);
        $this->assertStringNotContainsString('fbevents', $html);
        $this->assertStringContainsString('"ga4":"G-TEST1234"', $html);
    }

    public function test_la_configuration_ignore_un_identifiant_mal_forme(): void
    {
        putenv('GA4_MEASUREMENT_ID=<script>alert(1)</script>');
        putenv('META_PIXEL_ID=abc');
        $config = require config_path('analytics.php');
        putenv('GA4_MEASUREMENT_ID');
        putenv('META_PIXEL_ID');

        $this->assertSame('', $config['ga4_measurement_id']);
        $this->assertSame('', $config['meta_pixel_id']);
    }

    public function test_le_script_de_mesure_ne_transmet_aucune_donnee_personnelle(): void
    {
        $js = file_get_contents(public_path('js/analytics.js'));

        $this->assertStringContainsString('window.dckTrack = dckTrack', $js);
        $this->assertStringContainsString("var ALLOWED = { form_type: 1, offer_family: 1, location: 1, solution: 1 }", $js);
        foreach (['generate_lead', 'request_quote', 'click_demo', 'view_solution'] as $evt) {
            $this->assertStringContainsString($evt, $js);
        }
        // Les appels des pages ne passent que le type de demande / la famille d'offre.
        $accueil = $this->get('/')->getContent();
        $this->assertStringContainsString("dckTrack('generate_lead', { form_type: 'contact' })", $accueil);
        $this->assertStringContainsString("dckTrack('request_quote', { offer_family: devis.categorie })", $accueil);
    }

    public function test_succes_d_un_formulaire_marque_pour_generate_lead(): void
    {
        $this->post('/radiation', [
            'company_name' => 'Société Test',
            'siret' => 'CI-ABJ-2026-B-12345',
            'legal_form' => 'SARL',
            'reason' => 'Cessation d\'activité',
            'date_radiation' => '2026-12-31',
            'contact_name' => 'Awa Koné',
            'contact_email' => 'awa@example.com',
            'contact_phone' => '+225 07 00 00 00 00',
        ], ['referer' => url('/radiation')])->assertRedirect();

        $html = $this->get('/radiation')->getContent();
        $this->assertStringContainsString('data-dck-lead-success="radiation"', $html);
        $this->assertStringContainsString('data-dck-lead="radiation"', $html);
    }
}
