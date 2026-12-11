<?php

namespace Tests\Feature\Admin;

use App\Models\JournalActivite;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MediasTest extends TestCase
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

    public function test_import_converti_en_webp(): void
    {
        $this->admin();
        $this->post('/admin/medias', ['fichiers' => [$this->imagePng('Mon Image.png', 800, 500)], 'alt' => 'Une image jaune'])
            ->assertRedirect('/admin/medias')->assertSessionHas('status');

        $m = Media::firstOrFail();
        $this->assertSame('image/webp', $m->mime);
        $this->assertSame([800, 500], [$m->largeur, $m->hauteur]);
        $this->assertStringStartsWith('/medias/', $m->url);
        $this->assertStringEndsWith('.webp', $m->url);
        $this->assertSame('Une image jaune', $m->alt);
        $this->assertSame('image/webp', getimagesize($m->chemin())['mime']);
        $this->assertTrue(JournalActivite::where('action', 'media.import')->where('resultat', 'succes')->exists());

        $this->get('/admin/medias')->assertOk()->assertSee($m->url)->assertSee('800×500');

        $this->put('/admin/medias/'.$m->id, ['alt' => 'Nouveau texte'])->assertRedirect();
        $this->assertSame('Nouveau texte', $m->fresh()->alt);
    }

    public function test_svg_et_faux_fichiers_refuses(): void
    {
        $this->admin();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $faux = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "pas une image"; ?>');
        $this->post('/admin/medias', ['fichiers' => [$svg, $faux]])->assertSessionHas('erreur');
        $this->assertSame(0, Media::count());
        $this->assertTrue(JournalActivite::where('action', 'media.import')->where('resultat', 'echec')->exists());
    }

    public function test_media_utilise_par_une_page_publiee_non_supprimable(): void
    {
        $this->admin();
        $this->post('/admin/medias', ['fichiers' => [$this->imagePng('couverture.png'), $this->imagePng('dans-le-texte.png')]]);
        [$couverture, $texte] = Media::orderBy('id')->get()->all();

        $publiee = $this->creerPublication(['titre' => 'Page publiée', 'image_id' => $couverture->id, 'image_alt' => 'x']);
        $this->creerPublication(['titre' => 'Page programmée', 'slug' => 'programmee', 'publie_le' => now()->addDay(), 'html' => '<p><img src="'.$texte->url.'" alt="x"></p>']);

        $this->delete('/admin/medias/'.$couverture->id)->assertSessionHas('erreur', fn ($m) => str_contains($m, 'Page publiée'));
        $this->delete('/admin/medias/'.$texte->id)->assertSessionHas('erreur', fn ($m) => str_contains($m, 'Page programmée'));
        $this->assertSame(2, Media::count());
        $this->assertFileExists($couverture->chemin());
        $this->assertTrue(JournalActivite::where('action', 'media.suppression')->where('resultat', 'echec')->exists());

        // Une fois la page dépubliée, l'image peut être supprimée (fichier compris).
        $publiee->update(['statut' => 'brouillon']);
        $this->delete('/admin/medias/'.$couverture->id)->assertSessionHas('status');
        $this->assertNull(Media::find($couverture->id));
        $this->assertFileDoesNotExist($couverture->chemin());
        $this->assertNull($publiee->fresh()->image_id);
    }
}
