<?php

namespace Tests\Feature\Admin;

use App\Models\JournalActivite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attrs = []): User
    {
        return User::create(array_merge([
            'name' => 'Admin Test', 'email' => 'admin@example.test',
            'password' => 'motdepasse-solide-12', 'role' => 'admin',
        ], $attrs));
    }

    public function test_visiteur_redirige_vers_connexion(): void
    {
        $this->get('/admin')->assertRedirect('/admin/connexion');
        $this->get('/admin/connexion')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_connexion_et_deconnexion_journalisees(): void
    {
        $this->admin();
        $this->post('/admin/connexion', ['email' => 'admin@example.test', 'password' => 'motdepasse-solide-12'])
            ->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Tableau de bord');
        $this->assertTrue(JournalActivite::where('action', 'connexion')->exists());

        $this->post('/admin/deconnexion')->assertRedirect('/admin/connexion');
        $this->assertGuest();
        $this->assertTrue(JournalActivite::where('action', 'deconnexion')->exists());
    }

    public function test_mauvais_mot_de_passe_refuse_et_journalise(): void
    {
        $this->admin();
        $this->post('/admin/connexion', ['email' => 'admin@example.test', 'password' => 'faux'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(JournalActivite::where('action', 'connexion.echec')->where('resultat', 'echec')->exists());
    }

    public function test_compte_non_admin_refuse(): void
    {
        $this->admin(['email' => 'client@example.test', 'role' => 'user']);
        $this->post('/admin/connexion', ['email' => 'client@example.test', 'password' => 'motdepasse-solide-12'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $user = User::where('email', 'client@example.test')->first();
        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/connexion');
    }

    public function test_blocage_apres_tentatives_repetees(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/connexion', ['email' => 'admin@example.test', 'password' => 'faux']);
        }
        $this->post('/admin/connexion', ['email' => 'admin@example.test', 'password' => 'motdepasse-solide-12'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(JournalActivite::where('action', 'connexion.bloquee')->exists());
    }

    public function test_journal_non_modifiable(): void
    {
        $this->admin();
        $this->post('/admin/connexion', ['email' => 'admin@example.test', 'password' => 'motdepasse-solide-12']);
        $entree = JournalActivite::firstOrFail();

        $this->expectException(LogicException::class);
        $entree->update(['action' => 'autre']);
    }

    public function test_commande_creation_admin(): void
    {
        $this->artisan('admin:creer', ['email' => 'nouvel.admin@example.test', '--nom' => 'Nouvel Admin'])
            ->expectsQuestion('Mot de passe (8 caractères minimum, 12 conseillés ; laisser vide pour en générer un)', 'un-mot-de-passe-long')
            ->assertSuccessful();
        $u = User::where('email', 'nouvel.admin@example.test')->first();
        $this->assertSame('admin', $u->role);
        $this->assertNotSame('un-mot-de-passe-long', $u->getAuthPassword());
    }

    public function test_commande_refuse_un_mot_de_passe_trop_court(): void
    {
        $this->artisan('admin:creer', ['email' => 'court@example.test'])
            ->expectsQuestion('Mot de passe (8 caractères minimum, 12 conseillés ; laisser vide pour en générer un)', 'Abc123')
            ->assertFailed();
        $this->assertNull(User::where('email', 'court@example.test')->first());
    }
}
