<?php

namespace Tests\Feature;

use App\Support\Ressources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Centre de ressources, articles experts, profils, partage et page d'événement.
 * Les articles et experts sont des données de TEST écrites dans un dossier
 * temporaire : le contenu réel (resources/content/ressources) n'est pas touché.
 */
class RessourcesTest extends TestCase
{
    use RefreshDatabase;

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = sys_get_temp_dir() . '/dck-ressources-' . uniqid();
        File::ensureDirectoryExists($this->dossier);
        config([
            'ressources.dossier' => $this->dossier,
            'seo.base_url'       => 'https://portaildck.dc-knowing.com',
            'experts'            => [
                'auteur-test' => [
                    'nom' => 'Auteur Test', 'fonction' => 'Fonction de test',
                    'qualifications' => ['Qualification de test'],
                    'biographie' => "Biographie de test.\n\nSecond paragraphe de test.",
                    'linkedin' => 'https://www.linkedin.com/in/profil-de-test', 'mis_a_jour' => '2026-10-01',
                ],
                'relecteur-test' => ['nom' => 'Relecteur Test', 'fonction' => 'Relecteur de test', 'biographie' => 'Biographie du relecteur.'],
                'expert-vide'    => ['nom' => '', 'fonction' => '', 'biographie' => ''],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossier);
        parent::tearDown();
    }

    private function article(string $slug, array $meta = [], ?string $corps = null): void
    {
        $meta = array_merge([
            'titre' => "Titre de l'article de test {$slug}",
            'slug' => $slug,
            'resume' => 'Réponse courte de test. Deuxième phrase de test.',
            'axe' => 'fiscalite',
            'categorie' => 'Catégorie de test',
            'auteur' => 'auteur-test',
            'relecteur' => 'relecteur-test',
            'publie_le' => '2026-11-02',
            'mis_a_jour' => '2026-11-20',
            'derniere_verification' => '2026-11-21',
            'prochaine_revision' => '2027-05-21',
            'statut' => 'publie',
            'sources' => [[
                'intitule' => 'Texte officiel de test', 'autorite' => 'Autorité de test',
                'reference' => 'Article 0 (test)', 'url' => 'https://example.org/texte-test', 'consulte_le' => '2026-11-19',
            ]],
            'a_retenir' => ['Point de test à retenir.'],
            'faq' => [['question' => 'Question de test ?', 'reponse' => 'Réponse de test.']],
            'liens' => [['libelle' => 'Service CGA (test)', 'route' => 'services.cga']],
        ], $meta);

        $corps ??= "## Première section de test\n\nTexte.\n\n## Deuxième section de test\n\n### Sous-partie\n\nTexte.\n\n## Première section de test\n\nTitre en double.";
        File::put("{$this->dossier}/{$slug}.md", "---\n" . \Symfony\Component\Yaml\Yaml::dump($meta, 4) . "---\n\n" . $corps . "\n");
    }

    /** @return array<string, array> JSON-LD de la page indexés par @type */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $blocs = [];
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'JSON-LD non décodable : ' . $json);
            // Le <head> (lot 1) publie un @graph (organisation + site) : on indexe chaque nœud.
            foreach (isset($data['@graph']) ? $data['@graph'] : [$data] as $noeud) {
                $blocs[$noeud['@type']] = $noeud;
            }
        }

        return $blocs;
    }

    public function test_article_publie_respecte_le_gabarit_editorial(): void
    {
        $this->article('article-test');

        $r = $this->get('/ressources/article-test')->assertOk();
        $html = $r->getContent();

        $r->assertSee('<h1 class="res-h1" id="res-titre">Titre de l&#039;article de test article-test</h1>', false)
            ->assertSee('Réponse courte de test.')
            ->assertSee('Catégorie de test')
            ->assertSee('<a href="' . url('/experts/auteur-test') . '" rel="author">Auteur Test</a>, Fonction de test', false)
            ->assertSee('Relu par', false)->assertSee('Relecteur Test')
            ->assertSee('<time datetime="2026-11-02">2 novembre 2026</time>', false)
            ->assertSee('<time datetime="2026-11-20">20 novembre 2026</time>', false)
            ->assertSee('À retenir')->assertSee('Point de test à retenir.')
            ->assertSee('Dernière vérification')->assertSee('21 novembre 2026')
            ->assertSee('Texte officiel de test')->assertSee('Autorité : Autorité de test')
            ->assertSee('Référence citée : Article 0 (test)')->assertSee('Consulté le')
            ->assertSee('Question de test ?')
            ->assertSee('Service CGA (test)')
            ->assertSee('ne constitue pas un conseil juridique, fiscal, social ou comptable individualisé', false)
            ->assertDontSee('Brouillon — non publié')
            ->assertViewHas('seo', fn ($seo) => $seo['type'] === 'article' && empty($seo['robots'])
                && $seo['canonical'] === 'https://portaildck.dc-knowing.com/ressources/article-test');

        // Sommaire : chaque lien pointe vers une ancre existante, ancres uniques et stables.
        $this->assertStringContainsString('aria-labelledby="res-toc-titre"', $html);
        preg_match('#<nav class="res-toc".*?</nav>#s', $html, $toc);
        preg_match_all('#href="\#([^"]+)"#', $toc[0], $ancres);
        $this->assertContains('premiere-section-de-test', $ancres[1]);
        $this->assertContains('premiere-section-de-test-2', $ancres[1]);
        $this->assertContains('deuxieme-section-de-test', $ancres[1]);
        $this->assertNotContains('sous-partie', $ancres[1], 'Les H3 ne figurent pas au sommaire.');
        foreach ($ancres[1] as $id) {
            $this->assertSame(1, substr_count($html, 'id="' . $id . '"'), "Ancre #{$id} absente ou en double.");
        }
        $this->assertStringContainsString('<section aria-labelledby="premiere-section-de-test"><h2 id="premiere-section-de-test">', $html);

        // JSON-LD cohérent avec le contenu visible.
        $ld = $this->jsonLd($html);
        $post = $ld['BlogPosting'];
        $url = 'https://portaildck.dc-knowing.com/ressources/article-test';
        $this->assertSame($url . '#article', $post['@id']);
        $this->assertSame($url, $post['mainEntityOfPage']);
        $this->assertSame("Titre de l'article de test article-test", $post['headline']);
        $this->assertSame('Réponse courte de test. Deuxième phrase de test.', $post['description']);
        $this->assertSame('2026-11-02', $post['datePublished']);
        $this->assertSame('2026-11-20', $post['dateModified']);
        $this->assertSame(['@type' => 'Person', '@id' => 'https://portaildck.dc-knowing.com/experts/auteur-test#person', 'name' => 'Auteur Test', 'url' => 'https://portaildck.dc-knowing.com/experts/auteur-test'], $post['author']);
        $this->assertSame(['@id' => 'https://portaildck.dc-knowing.com/#organization'], $post['publisher']);
        $this->assertSame('fr-CI', $post['inLanguage']);
        $this->assertArrayNotHasKey('image', $post, 'Pas d’image déclarée : pas de champ image.');

        $fil = $ld['BreadcrumbList']['itemListElement'];
        $this->assertSame(['Accueil', 'Ressources', "Titre de l'article de test article-test"], array_column($fil, 'name'));
        $this->assertSame([1, 2, 3], array_column($fil, 'position'));
        $this->assertSame($url, $fil[2]['item']);
        preg_match('#<nav class="res-crumb".*?</nav>#s', $html, $crumb);
        $visibles = array_map(fn ($t) => html_entity_decode(trim(strip_tags($t)), ENT_QUOTES), explode('</li>', $crumb[0]));
        $this->assertSame(array_column($fil, 'name'), array_values(array_filter($visibles)));

        $this->assertSame('Question de test ?', $ld['FAQPage']['mainEntity'][0]['name']);
        $this->assertSame('Réponse de test.', $ld['FAQPage']['mainEntity'][0]['acceptedAnswer']['text']);

        // Barre de partage et IA.
        foreach (['data-share-action="copy"', 'linkedin.com/sharing/share-offsite/?url=', 'https://wa.me/?text=', 'https://chatgpt.com/', 'https://www.perplexity.ai/', 'https://gemini.google.com/app', 'js/share.js'] as $attendu) {
            $this->assertStringContainsString($attendu, $html);
        }
    }

    public function test_date_avec_heure_et_image_sont_balisees_en_iso(): void
    {
        $this->article('avec-heure', ['publie_le' => '2026-11-02T09:00:00', 'mis_a_jour' => null, 'image' => 'images/test.webp', 'image_alt' => 'Visuel de test', 'faq' => []]);

        $html = $this->get('/ressources/avec-heure')->assertOk()
            ->assertSee('<time datetime="2026-11-02T09:00:00+00:00">', false)->getContent();
        $ld = $this->jsonLd($html);
        $this->assertSame('2026-11-02T09:00:00+00:00', $ld['BlogPosting']['datePublished']);
        $this->assertSame('2026-11-02T09:00:00+00:00', $ld['BlogPosting']['dateModified']);
        $this->assertSame(['https://portaildck.dc-knowing.com/images/test.webp'], $ld['BlogPosting']['image']);
        $this->assertArrayNotHasKey('FAQPage', $ld, 'Pas de FAQ visible : pas de FAQPage.');
    }

    public function test_centre_de_ressources_liste_les_articles_publies_par_axe(): void
    {
        $this->article('article-publie');
        $this->article('article-brouillon', ['statut' => 'brouillon']);
        $this->article('article-auteur-vide', ['auteur' => 'expert-vide']);
        $this->article('article-archive', ['statut' => 'archive']);

        $this->get('/ressources')->assertOk()
            ->assertSee('Titre de l&#039;article de test article-publie', false)
            ->assertSee('id="fiscalite"', false)
            ->assertSee(route('services.cga'), false)
            ->assertDontSee('article-brouillon')
            ->assertDontSee('article-auteur-vide')
            ->assertDontSee('article-archive')
            ->assertViewHas('seo', fn ($seo) => empty($seo['robots']));

        // Contrat du lot 1 (sitemap, llms.txt).
        $publies = Ressources::articlesPublies();
        $this->assertSame(['article-publie'], $publies->pluck('slug')->all());
        $this->assertSame('2026-11-20', $publies->first()['mis_a_jour']);
        foreach (['slug', 'titre', 'resume', 'mis_a_jour'] as $cle) {
            $this->assertArrayHasKey($cle, $publies->first());
        }
        $experts = Ressources::expertsPublies();
        $this->assertSame(['auteur-test', 'relecteur-test'], $experts->pluck('slug')->all());
        $this->assertSame('2026-10-01', $experts->first()['mis_a_jour']);
        $this->assertSame('2026-11-20', $experts->firstWhere('slug', 'relecteur-test')['mis_a_jour']);
    }

    public function test_centre_vide_est_honnete_et_non_indexe(): void
    {
        $this->get('/ressources')->assertOk()
            ->assertSee('Articles en cours de publication')
            ->assertSee(route('services.cga'), false)
            ->assertViewHas('seo', fn ($seo) => $seo['robots'] === 'noindex,follow');
    }

    public function test_brouillon_et_a_verifier_repondent_404_en_production(): void
    {
        $this->article('article-brouillon', ['statut' => 'brouillon']);
        $this->article('article-a-verifier', ['statut' => 'a_verifier']);
        $this->article('article-auteur-vide', ['auteur' => 'expert-vide']);

        $this->app['env'] = 'production';
        $this->get('/ressources/article-brouillon')->assertNotFound();
        $this->get('/ressources/article-a-verifier')->assertNotFound();
        $this->get('/ressources/article-auteur-vide')->assertNotFound();
        $this->get('/ressources/inexistant')->assertNotFound();
    }

    public function test_brouillon_visible_en_local_avec_bandeau_et_noindex(): void
    {
        $this->article('article-brouillon', ['statut' => 'brouillon']);

        $this->app['env'] = 'local';
        $this->get('/ressources/article-brouillon')->assertOk()
            ->assertSee('Brouillon — non publié')
            ->assertViewHas('seo', fn ($seo) => $seo['robots'] === 'noindex,follow');
        $this->get('/ressources')->assertOk()->assertSee('Aperçu local — contenus non publiés');
    }

    public function test_article_archive_conserve_avec_avertissement_et_noindex(): void
    {
        $this->article('nouvelle-version');
        $this->article('ancienne-version', ['statut' => 'archive', 'remplace_par' => 'nouvelle-version']);

        $this->app['env'] = 'production';
        $this->get('/ressources/ancienne-version')->assertOk()
            ->assertSee('Article archivé')
            ->assertSee(route('ressources.show', 'nouvelle-version'), false)
            ->assertViewHas('seo', fn ($seo) => $seo['robots'] === 'noindex,follow');
    }

    public function test_profil_expert(): void
    {
        $this->article('article-publie');

        $this->get('/experts/expert-vide')->assertNotFound();
        $this->get('/experts/inconnu')->assertNotFound();

        $r = $this->get('/experts/auteur-test')->assertOk()
            ->assertSee('<h1 class="res-h1" id="expert-nom">Auteur Test</h1>', false)
            ->assertSee('Fonction de test')->assertSee('Qualification de test')
            ->assertSee('Second paragraphe de test.')
            ->assertSee(route('ressources.show', 'article-publie'), false);

        $ld = $this->jsonLd($r->getContent());
        $this->assertSame('https://portaildck.dc-knowing.com/experts/auteur-test', $ld['ProfilePage']['@id']);
        $person = $ld['ProfilePage']['mainEntity'];
        $this->assertSame('Person', $person['@type']);
        $this->assertSame('Auteur Test', $person['name']);
        $this->assertSame('Fonction de test', $person['jobTitle']);
        $this->assertSame(['https://www.linkedin.com/in/profil-de-test'], $person['sameAs']);
        $this->assertSame(['@id' => 'https://portaildck.dc-knowing.com/#organization'], $person['worksFor']);
        $this->assertSame(['Accueil', 'Ressources', 'Auteur Test'], array_column($ld['BreadcrumbList']['itemListElement'], 'name'));
    }

    public function test_contenu_reel_gabarit_et_auteur_modele_jamais_publies(): void
    {
        config(['ressources.dossier' => resource_path('content/ressources'), 'experts' => require config_path('experts.php')]);

        $this->assertFalse(Ressources::expertsPublies()->contains('slug', 'exemple-auteur'), 'Le modèle d\'auteur ne doit jamais être publié.');
        $this->assertTrue(Ressources::articles()->contains('slug', 'exemple-gabarit'), 'Le gabarit doit être lisible.');
        $this->assertFalse(Ressources::articlesPublies()->contains('slug', 'exemple-gabarit'));
        $this->get('/ressources/exemple-gabarit')->assertNotFound();
        $this->get('/experts/exemple-auteur')->assertNotFound();

        $this->artisan('ressources:registre')->assertSuccessful();
    }

    public function test_page_evenement_balisage_event_fil_d_ariane_et_partage(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00', 'Africa/Abidjan'));

        $r = $this->get('/actualites/journees-portes-ouvertes-2026')->assertOk();
        $html = $r->getContent();
        $ld = $this->jsonLd($html);

        $e = $ld['Event'];
        $this->assertSame('Journées Portes Ouvertes', $e['name']);
        $this->assertSame(config('actualites.0.accroche'), $e['description']);
        $this->assertSame('2026-12-16T08:30:00+00:00', $e['startDate']);
        $this->assertSame('2026-12-18T18:00:00+00:00', $e['endDate']);
        $this->assertSame('https://schema.org/EventScheduled', $e['eventStatus']);
        $this->assertSame('https://schema.org/OfflineEventAttendanceMode', $e['eventAttendanceMode']);
        $this->assertSame('Place', $e['location']['@type']);
        $this->assertSame([
            '@type' => 'PostalAddress', 'streetAddress' => 'Cocody Riviera 2, Collège André Malraux',
            'addressLocality' => 'Abidjan', 'addressCountry' => 'CI',
        ], $e['location']['address']);
        $this->assertSame('https://portaildck.dc-knowing.com/images/jpo/affiche-jpo-invitation.webp', $e['image'][0]);
        $this->assertSame(['@id' => 'https://portaildck.dc-knowing.com/#organization'], $e['organizer']);
        $this->assertTrue($e['isAccessibleForFree']);
        $this->assertArrayNotHasKey('offers', $e);

        $this->assertSame(['Accueil', 'Actualités', 'Journées Portes Ouvertes'], array_column($ld['BreadcrumbList']['itemListElement'], 'name'));
        $r->assertSee('<nav class="res-crumb" aria-label="Fil d\'Ariane">', false)
            ->assertSee('<span aria-current="page">Journées Portes Ouvertes</span>', false)
            ->assertSee('Cocody Riviera 2, Collège André Malraux, Abidjan', false);

        foreach (['data-share-action="copy"', 'linkedin.com/sharing/share-offsite/?url=', 'https://wa.me/?text=', 'data-share-service="ChatGPT"', 'data-share-service="Perplexity"', 'data-share-service="Gemini"', 'data-share-kind="evenement"'] as $attendu) {
            $this->assertStringContainsString($attendu, $html);
        }
        $this->assertStringContainsString(route('ressources.index'), $html);
    }

    public function test_page_actualites_renvoie_vers_les_ressources(): void
    {
        $this->get('/actualites')->assertOk()->assertSee(route('ressources.index'), false);
    }
}
