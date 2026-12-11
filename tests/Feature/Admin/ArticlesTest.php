<?php

namespace Tests\Feature\Admin;

use App\Models\JournalActivite;
use App\Models\Publication;
use App\Support\Ressources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticlesTest extends TestCase
{
    use ContenusTestHelpers, RefreshDatabase;

    private const HTML = <<<'HTML'
<section class="encadre" id="resume">
  <h2>Les points clés</h2>
  <p onmouseover="alert(1)">Un paragraphe <a href="javascript:alert(1)">piégé</a> et <a href="https://www.dgi.gouv.ci" target="_blank">un lien</a>.</p>
  <script>alert('xss')</script>
  <img src="/images/logo.png" onerror="alert(2)" alt="Logo">
  <table><tr><th>Impôt</th><td>Taux</td></tr></table>
  <blockquote>Une citation</blockquote>
</section>
<h2>Deuxième partie</h2>
<p>Suite.</p>
HTML;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerMedias();
    }

    protected function tearDown(): void
    {
        $this->nettoyerMedias();
        parent::tearDown();
    }

    private function formulaire(array $champs = []): array
    {
        return array_merge([
            'titre' => 'TVA : les pièges de la déduction',
            'slug' => '',
            'titre_seo' => 'Déduction de TVA : les pièges à éviter',
            'meta_description' => 'Les erreurs fréquentes de déduction de TVA et comment les éviter.',
            'html' => self::HTML,
            'css' => ".encadre { border: 2px solid #000; padding: 16px }\nbody { color: #111 }\n@media (max-width: 600px) { .encadre { padding: 8px } }",
            'action' => 'publier',
        ], $champs);
    }

    public function test_acces_refuse_sans_connexion(): void
    {
        foreach (['/admin/articles', '/admin/articles/creer', '/admin/actualites', '/admin/medias'] as $url) {
            $this->get($url)->assertRedirect('/admin/connexion');
        }
        $this->post('/admin/articles', $this->formulaire())->assertRedirect('/admin/connexion');
        $this->post('/admin/articles/apercu', $this->formulaire())->assertRedirect('/admin/connexion');
        $this->assertSame(0, Publication::count());
    }

    public function test_creation_par_html_colle_et_rendu_public_securise(): void
    {
        $this->admin();
        $this->get('/admin/articles/creer')->assertOk()->assertSee('Code HTML du contenu');

        $r = $this->post('/admin/articles', $this->formulaire());
        $p = Publication::firstOrFail();
        $r->assertRedirect(route('admin.articles.edit', $p->id));

        $this->assertSame('tva-les-pieges-de-la-deduction', $p->slug);
        $this->assertSame(self::HTML, $p->html, 'Le HTML saisi est conservé tel quel');
        $this->assertTrue($p->estVisible());
        $this->assertSame(1, $p->versions()->count());
        $this->assertTrue(JournalActivite::where('action', 'article.creation')->exists());
        $this->assertTrue(JournalActivite::where('action', 'article.publication')->exists());

        $page = $this->get('/ressources/'.$p->slug)->assertOk();
        $html = $page->getContent();
        // Même gabarit que les articles existants.
        $page->assertSee('res-article', false)->assertSee('res-crumb', false)->assertSee('data-share', false)
            ->assertSee('<title>Déduction de TVA : les pièges à éviter | DC-KNOWING</title>', false)
            ->assertSee('<link rel="canonical" href="https://portaildck.dc-knowing.com/ressources/tva-les-pieges-de-la-deduction">', false)
            ->assertSee('"@type":"Article"', false);
        // Contenu dans son conteneur, CSS isolé.
        $this->assertStringContainsString('class="dk-pub dk-pub-'.$p->id.' res-prose"', $html);
        $this->assertStringContainsString('.dk-pub-'.$p->id.' .encadre{border:2px solid #000;padding:16px}', $html);
        $this->assertStringContainsString('.dk-pub-'.$p->id.'{color:#111}', $html);
        $this->assertStringContainsString('<table>', $html);
        $this->assertStringContainsString('<blockquote>Une citation</blockquote>', $html);
        $this->assertStringContainsString('id="les-points-cles"', $html);
        // Neutralisé.
        $this->assertStringNotContainsString("alert('xss')", $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('onmouseover', $html);
        $this->assertStringNotContainsString('javascript:alert', $html);

        // Liste des ressources.
        $this->get('/ressources')->assertOk()->assertSee('TVA : les pièges de la déduction');
    }

    public function test_slug_deja_pris_par_un_article_fichier_refuse(): void
    {
        $this->admin();
        $existant = Ressources::articles()->first()['slug'];
        $this->post('/admin/articles', $this->formulaire(['slug' => $existant]))->assertSessionHasErrors('slug');
        $this->assertSame(0, Publication::count());
    }

    public function test_apercu_identique_au_rendu_public_et_sans_suivi(): void
    {
        $this->admin();
        $this->post('/admin/articles', $this->formulaire());
        $p = Publication::firstOrFail();

        $public = $this->get('/ressources/'.$p->slug)->getContent();
        $apercu = $this->get('/admin/articles/'.$p->id.'/apercu')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')->getContent();

        $this->assertStringContainsString('Aperçu non publié', $apercu);
        $this->assertStringContainsString('<meta name="robots" content="noindex,nofollow">', $apercu);
        $this->assertStringNotContainsString('js/analytics.js', $apercu);
        $this->assertStringNotContainsString('googletagmanager', $apercu);

        // Même contenu (gabarit, HTML assaini, CSS isolé) que la page publique.
        $extraire = fn (string $h) => preg_match('#<article class="res-article".*</article>#s', $h, $m) ? $m[0] : '';
        $this->assertNotSame('', $extraire($public));
        $this->assertSame($extraire($public), $extraire($apercu));

        // Aperçu d'un contenu non enregistré (POST du formulaire).
        $this->post('/admin/articles/apercu', $this->formulaire(['titre' => 'Brouillon jamais enregistré', 'html' => '<p>Texte provisoire</p><script>x()</script>']))
            ->assertOk()->assertSee('Aperçu non publié')->assertSee('Brouillon jamais enregistré')
            ->assertSee('Texte provisoire')->assertDontSee('<script>x()', false);
        $this->assertSame(1, Publication::count());
    }

    public function test_programmation_invisible_avant_l_heure_puis_visible(): void
    {
        $this->admin();
        $date = now()->addDays(2)->setSeconds(0);
        $this->post('/admin/articles', $this->formulaire(['action' => 'programmer', 'publie_le' => $date->format('Y-m-d\TH:i')]))->assertSessionHasNoErrors();
        $p = Publication::firstOrFail();
        $this->assertSame('programme', $p->etat());
        $this->assertTrue(JournalActivite::where('action', 'article.programmation')->exists());

        $this->get('/ressources/'.$p->slug)->assertNotFound();
        $this->get('/ressources')->assertDontSee($p->titre);
        $this->get('/sitemap-ressources.xml')->assertDontSee($p->slug);

        $this->travelTo($date->copy()->addMinute());
        $this->get('/ressources/'.$p->slug)->assertOk()->assertSee($p->titre);
        $this->get('/sitemap-ressources.xml')->assertSee('/ressources/'.$p->slug);
    }

    public function test_programmation_refusee_sans_date_future(): void
    {
        $this->admin();
        $this->post('/admin/articles', $this->formulaire(['action' => 'programmer', 'publie_le' => now()->subDay()->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('publie_le');
    }

    public function test_brouillon_invisible_et_depublication_404(): void
    {
        $this->admin();
        $this->post('/admin/articles', $this->formulaire(['action' => 'brouillon']));
        $p = Publication::firstOrFail();
        $this->get('/ressources/'.$p->slug)->assertNotFound();

        $this->put('/admin/articles/'.$p->id, $this->formulaire(['action' => 'publier', 'slug' => $p->slug]));
        $this->get('/ressources/'.$p->slug)->assertOk();

        $this->post('/admin/articles/'.$p->id.'/depublier')->assertRedirect();
        $this->assertSame('brouillon', $p->fresh()->statut);
        $this->get('/ressources/'.$p->slug)->assertNotFound();
        $this->assertTrue(JournalActivite::where('action', 'article.depublication')->exists());

        $this->post('/admin/articles/'.$p->id.'/archiver');
        $this->get('/ressources/'.$p->slug)->assertNotFound();

        $this->delete('/admin/articles/'.$p->id, ['confirmation' => 'oui'])->assertRedirect('/admin/articles');
        $this->assertSoftDeleted($p);
        $this->assertTrue(JournalActivite::where('action', 'article.suppression')->exists());
    }

    public function test_modification_d_un_article_publie(): void
    {
        $this->admin();
        $this->post('/admin/articles', $this->formulaire());
        $p = Publication::firstOrFail();
        $publieLe = $p->publie_le->toIso8601String();

        $this->travel(1)->hours();
        $this->put('/admin/articles/'.$p->id, $this->formulaire(['action' => 'enregistrer', 'slug' => $p->slug, 'html' => '<p>Contenu corrigé</p>']))
            ->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertTrue($p->estVisible());
        $this->assertSame($publieLe, $p->publie_le->toIso8601String(), 'La date de publication est conservée');
        $this->get('/ressources/'.$p->slug)->assertSee('Contenu corrigé');
        $this->assertSame(2, $p->versions()->count());
    }

    public function test_versions_et_restauration(): void
    {
        $this->admin();
        $this->post('/admin/articles', $this->formulaire(['html' => '<p>Version un</p>']));
        $p = Publication::firstOrFail();
        $this->put('/admin/articles/'.$p->id, $this->formulaire(['action' => 'enregistrer', 'slug' => $p->slug, 'html' => '<p>Version deux, erronée</p>']));
        $this->assertSame(2, $p->versions()->count());

        $this->get('/admin/articles/'.$p->id.'/versions')->assertOk()->assertSee('n° 1')->assertSee('n° 2');
        $v1 = $p->versions()->where('numero', 1)->firstOrFail();
        $this->get('/admin/articles/'.$p->id.'/versions/'.$v1->id)->assertOk()->assertSee('Version un');

        $this->post('/admin/articles/'.$p->id.'/versions/'.$v1->id.'/restaurer')->assertRedirect(route('admin.articles.edit', $p->id));
        $p->refresh();
        $this->assertSame('<p>Version un</p>', $p->html);
        $this->assertSame(3, $p->versions()->count());
        $this->assertSame('restauration', $p->versions()->first()->motif);
        $this->get('/ressources/'.$p->slug)->assertSee('Version un')->assertDontSee('Version deux');
        $this->assertTrue(JournalActivite::where('action', 'article.restauration_version')->where('resultat', 'succes')->exists());
    }

    public function test_sitemap_et_llms_contiennent_la_publication(): void
    {
        $p = $this->creerPublication(['slug' => 'nouvelle-publication-seo', 'titre' => 'Nouvelle publication SEO']);
        $this->get('/sitemap-ressources.xml')->assertOk()
            ->assertSee('<loc>https://portaildck.dc-knowing.com/ressources/nouvelle-publication-seo</loc><lastmod>'.$p->updated_at->toDateString().'</lastmod>', false);
        $this->get('/llms.txt')->assertSee('[Nouvelle publication SEO](https://portaildck.dc-knowing.com/ressources/nouvelle-publication-seo)', false);
    }

    public function test_anciens_articles_fichiers_intacts(): void
    {
        $slugs = Ressources::articlesPublies()->pluck('slug')->take(3);
        $this->assertNotEmpty($slugs);
        $avant = $slugs->mapWithKeys(fn ($s) => [$s => $this->get('/ressources/'.$s)->assertOk()->getContent()]);
        $listeAvant = $this->get('/ressources')->getContent();
        $sitemapAvant = $this->get('/sitemap-ressources.xml')->getContent();

        // Publications en base : brouillon, programmée, et même slug qu'un article fichier (forcé en base).
        $this->creerPublication(['slug' => 'brouillon-x', 'statut' => 'brouillon']);
        $this->creerPublication(['slug' => 'programme-x', 'publie_le' => now()->addDay()]);
        $this->creerPublication(['slug' => $slugs->first(), 'titre' => 'Usurpation', 'html' => '<p>Ne doit jamais apparaître</p>']);

        foreach ($avant as $slug => $html) {
            $this->assertSame($html, $this->get('/ressources/'.$slug)->getContent(), "Rendu modifié pour /ressources/{$slug}");
        }
        $this->assertSame($listeAvant, $this->get('/ressources')->getContent());
        $this->assertSame($sitemapAvant, $this->get('/sitemap-ressources.xml')->getContent());
    }
}
