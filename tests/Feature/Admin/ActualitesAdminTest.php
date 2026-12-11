<?php

namespace Tests\Feature\Admin;

use App\Models\JournalActivite;
use App\Models\Media;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActualitesAdminTest extends TestCase
{
    use ContenusTestHelpers, RefreshDatabase;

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

    public function test_actualite_avec_photo_importee_et_html_visible_cote_public(): void
    {
        $this->admin();
        $this->post('/admin/actualites', [
            'titre' => 'Partenariat avec la Chambre de commerce',
            'meta_description' => 'Le cabinet signe un partenariat de formation.',
            'html' => '<p>Le cabinet DC-KNOWING a signé un <strong>partenariat</strong>.</p>',
            'css' => 'p { font-size: 18px }',
            'image_fichier' => $this->imagePng('signature.png', 2400, 1600),
            'image_alt' => 'Signature du partenariat au siège du cabinet',
            'action' => 'publier',
        ])->assertSessionHasNoErrors();

        $p = Publication::firstOrFail();
        $this->assertSame('actualite', $p->type);
        $media = Media::firstOrFail();
        $this->assertSame($media->id, $p->image_id);
        $this->assertSame(2000, $media->largeur, 'Largeur limitée à 2000 px');
        $this->assertSame('image/webp', $media->mime);
        $this->assertFileExists($media->chemin());

        $this->get('/actualites/'.$p->slug)->assertOk()
            ->assertSee('Partenariat avec la Chambre de commerce')
            ->assertSee('<strong>partenariat</strong>', false)
            ->assertSee($media->url, false)
            ->assertSee('Signature du partenariat au siège du cabinet')
            ->assertSee('.dk-pub-'.$p->id.' p{font-size:18px}', false)
            ->assertSee('"@type":"NewsArticle"', false)
            ->assertSee('<meta property="og:image" content="https://portaildck.dc-knowing.com'.$media->url.'">', false);

        $this->get('/actualites')->assertOk()->assertSee('Partenariat avec la Chambre de commerce')->assertSee('Journées Portes Ouvertes');
        $this->get('/sitemap-pages.xml')->assertSee('/actualites/'.$p->slug);
        $this->get('/llms.txt')->assertSee('/actualites/'.$p->slug);
    }

    public function test_page_evenement_existante_intacte(): void
    {
        $avant = $this->get('/actualites/journees-portes-ouvertes-2026')->assertOk()->getContent();
        $this->creerPublication(['type' => 'actualite', 'slug' => 'autre-actualite']);
        $this->assertSame($avant, $this->get('/actualites/journees-portes-ouvertes-2026')->getContent());

        $this->admin();
        $this->post('/admin/actualites', ['titre' => 'JPO', 'slug' => 'journees-portes-ouvertes-2026', 'html' => '<p>x</p>', 'action' => 'brouillon'])
            ->assertSessionHasErrors('slug');
    }

    public function test_modification_depublication_suppression(): void
    {
        $this->admin();
        $this->post('/admin/actualites', ['titre' => 'Formation fiscale de janvier', 'html' => '<p>Première version</p>', 'action' => 'publier']);
        $p = Publication::firstOrFail();
        $this->get('/actualites/'.$p->slug)->assertOk()->assertSee('Première version');

        $this->put('/admin/actualites/'.$p->id, ['titre' => 'Formation fiscale de janvier', 'slug' => $p->slug, 'html' => '<p>Programme mis à jour</p>', 'action' => 'enregistrer']);
        $this->get('/actualites/'.$p->slug)->assertSee('Programme mis à jour');
        $this->assertTrue(JournalActivite::where('action', 'actualite.modification')->exists());

        $this->post('/admin/actualites/'.$p->id.'/depublier');
        $this->get('/actualites/'.$p->slug)->assertNotFound();
        $this->get('/actualites')->assertDontSee('Formation fiscale de janvier');

        $this->delete('/admin/actualites/'.$p->id, ['confirmation' => 'oui']);
        $this->assertSoftDeleted($p);
        $this->get('/admin/actualites')->assertOk()->assertDontSee('<strong>Formation fiscale de janvier</strong>', false);
    }

    public function test_un_article_n_est_pas_servi_comme_actualite(): void
    {
        $p = $this->creerPublication(['type' => 'article', 'slug' => 'seulement-article']);
        $this->get('/actualites/seulement-article')->assertNotFound();
        $this->get('/ressources/seulement-article')->assertOk();
        $this->admin();
        $this->get('/admin/actualites/'.$p->id.'/modifier')->assertNotFound();
    }
}
