<?php

namespace Tests\Feature\Admin;

use App\Models\Demande;
use App\Models\User;
use App\Support\Actualites;
use App\Support\Journal;
use App\Support\Ressources;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Tableau de bord : chiffres réels, dernières demandes et opérations, accès rapides. */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Tableau', 'email' => 'admin@example.test',
            'password' => 'motdepasse-solide-12', 'role' => 'admin',
        ]);
    }

    private function demande(array $attrs = []): Demande
    {
        return Demande::create(array_merge([
            'reference' => Demande::prochaineReference(), 'type' => 'contact', 'nom' => 'Awa Koné',
            'offre_libelle' => 'Demande de contact', 'payload' => ['nom' => 'Awa Koné'],
        ], $attrs));
    }

    public function test_chiffres_reels_sans_table_publications(): void
    {
        $this->assertFalse(Schema::hasTable('publications'));
        $this->demande();
        $this->demande(['lu_le' => now()]);
        $ancienne = $this->demande(['nom' => 'Ancienne']);
        $ancienne->forceFill(['created_at' => now()->subDays(20)])->save();
        Journal::admin('article.publication', ['type' => 'Publication', 'id' => 1, 'libelle' => 'Article test']);
        Journal::technique('erreur.serveur', 'erreur', 'Ne doit pas apparaître dans les opérations');

        $this->actingAs($this->admin());
        $res = $this->get('/admin')->assertOk();

        $kpi = $res->viewData('kpi');
        $this->assertSame(3, $kpi['demandes']);
        $this->assertSame(2, $kpi['recentes']);
        $this->assertSame(2, $kpi['non_lues']);
        $this->assertSame(0, $kpi['articles_base']);
        $this->assertSame(Ressources::articlesPublies()->count(), $kpi['articles_fichiers']);
        $this->assertSame(Actualites::toutes()->count(), $kpi['actualites_fichiers']);

        $res->assertSee('Demandes reçues au total')
            ->assertSee('Ancienne')
            ->assertSee('Article : publication')->assertSee('Article test')
            ->assertDontSee('Ne doit pas apparaître dans les opérations')
            ->assertSee('Consulter les demandes')->assertSee('Journal des activités')
            ->assertDontSee('Nouvel article');
    }

    public function test_publications_comptees_si_la_table_existe(): void
    {
        Schema::create('publications', function (Blueprint $t) {
            $t->id();
            $t->string('type');
            $t->string('statut');
            $t->timestamp('publie_le')->nullable();
        });
        DB::table('publications')->insert([
            ['type' => 'article', 'statut' => 'publie', 'publie_le' => now()->subDay()],
            ['type' => 'article', 'statut' => 'publie', 'publie_le' => now()->addDay()], // programmé
            ['type' => 'article', 'statut' => 'brouillon', 'publie_le' => null],
            ['type' => 'actualite', 'statut' => 'publie', 'publie_le' => now()->subHour()],
        ]);

        $this->actingAs($this->admin());
        $kpi = $this->get('/admin')->assertOk()->viewData('kpi');
        $this->assertSame(1, $kpi['articles_base']);
        $this->assertSame(1, $kpi['actualites_base']);
        $this->assertSame(1 + $kpi['articles_fichiers'], $kpi['articles']);
    }
}
