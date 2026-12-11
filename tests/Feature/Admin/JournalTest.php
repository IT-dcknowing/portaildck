<?php

namespace Tests\Feature\Admin;

use App\Models\JournalActivite;
use App\Models\User;
use App\Support\Journal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use LogicException;
use Tests\TestCase;

/** Module « Journal » : consultation filtrable, aucune modification possible. */
class JournalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Journal', 'email' => 'admin@example.test',
            'password' => 'motdepasse-solide-12', 'role' => 'admin',
        ]);
    }

    private function entrees(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 09:00', 'Africa/Abidjan'));
        Journal::technique('media.import', 'erreur', 'Format refusé (ancien)');
        $this->travelBack();
        Journal::formulaire('contact', 'succes', 'DEM-2026-00042');
        Journal::formulaire('devis', 'erreur', null, 'Demande non enregistrée : panne');
        Journal::admin('article.publication', ['type' => 'Publication', 'id' => 7, 'libelle' => 'Loi de finances 2027']);
    }

    public function test_acces_refuse_sans_connexion(): void
    {
        $this->get('/admin/journal')->assertRedirect('/admin/connexion');
    }

    public function test_liste_et_filtres(): void
    {
        $this->entrees();
        $this->actingAs($this->admin());

        $this->get('/admin/journal')->assertOk()
            ->assertSee('Journal des activités')
            ->assertSee('Formulaire : Demande de contact')
            ->assertSee('DEM-2026-00042')
            ->assertSee('Article : publication')
            ->assertSee('Loi de finances 2027')
            ->assertSee('Format refusé (ancien)');

        $this->get('/admin/journal?categorie=formulaire')->assertSee('DEM-2026-00042')->assertDontSee('Loi de finances 2027');
        $this->get('/admin/journal?categorie=admin')->assertSee('Loi de finances 2027')->assertDontSee('DEM-2026-00042');
        $this->get('/admin/journal?resultat=erreur')->assertSee('panne')->assertDontSee('Loi de finances 2027');
        $this->get('/admin/journal?action=formulaire.devis')->assertSee('panne')->assertDontSee('DEM-2026-00042');
        $this->get('/admin/journal?q=finances')->assertSee('Loi de finances 2027')->assertDontSee('panne');
        $this->get('/admin/journal?du=2026-11-01&au=2026-11-30')->assertSee('Format refusé (ancien)')->assertDontSee('Loi de finances 2027');
        $this->get('/admin/journal?du=2026-12-01')->assertDontSee('Format refusé (ancien)')->assertSee('Loi de finances 2027');
    }

    public function test_le_journal_n_est_pas_modifiable(): void
    {
        $this->entrees();
        $this->actingAs($this->admin());
        $id = JournalActivite::first()->id;

        // Aucune route d'écriture.
        $this->post('/admin/journal', [])->assertStatus(405);
        $this->delete('/admin/journal/'.$id)->assertNotFound();
        $this->put('/admin/journal/'.$id, [])->assertNotFound();

        // Ni par le modèle.
        $entree = JournalActivite::find($id);
        try {
            $entree->update(['message' => 'falsifié']);
            $this->fail('La modification aurait dû être refusée.');
        } catch (LogicException) {
        }
        try {
            $entree->delete();
            $this->fail('La suppression aurait dû être refusée.');
        } catch (LogicException) {
        }
        $this->assertSame(4, JournalActivite::count());
        $this->assertNotSame('falsifié', JournalActivite::find($id)->message);
    }

    public function test_pagination_du_journal(): void
    {
        for ($i = 0; $i < 55; $i++) {
            Journal::technique('test.pagination', 'erreur', 'Entrée '.$i);
        }
        $this->actingAs($this->admin());
        $this->get('/admin/journal')->assertOk()->assertSee('Page 1 sur 2');
        $this->get('/admin/journal?page=2')->assertOk()->assertSee('Page 2 sur 2');
    }
}
