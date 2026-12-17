<?php

namespace Tests\Feature\Admin;

use App\Mail\DossierCreationConseillerMail;
use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Models\User;
use App\Services\CreationDossiers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Relances automatiques des dossiers de création (spécification §5). */
class CreationRelancesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['dck.notify_recipients' => ['equipe@dc-knowing.test']]);
        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));
    }

    private function dossier(): DossierCreation
    {
        $conseiller = User::firstOrCreate(['email' => 'conseil@example.test'], ['name' => 'Conseil', 'password' => 'motdepasse-solide-12', 'role' => 'admin']);
        [$d] = app(CreationDossiers::class)->creer(['forme' => 'sarl', 'client_nom' => 'Awa', 'client_email' => 'awa@example.test']);
        $d->forceFill(['conseiller_id' => $conseiller->id])->save();

        return $d;
    }

    private function relances(): int
    {
        return Mail::sent(DossierCreationMail::class, fn ($m) => $m->evenement === 'relance')->count();
    }

    private function alertes(): int
    {
        return Mail::sent(DossierCreationConseillerMail::class, fn ($m) => str_contains($m->sujet, 'en attente'))->count();
    }

    public function test_relances_j2_j5_puis_alerte_j7_une_seule_fois(): void
    {
        $d = $this->dossier();

        $this->travel(1)->days();
        $this->artisan('creation:relancer')->assertSuccessful();
        $this->assertSame(0, $this->relances());

        $this->travel(1)->days(); // J+2
        $this->artisan('creation:relancer')->assertSuccessful();
        $this->artisan('creation:relancer')->assertSuccessful(); // idempotente
        $this->assertSame(1, $this->relances());
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'relance' && str_contains($m->donnees['manque'], '4 questions'));
        $this->assertSame(1, $d->fresh()->nb_relances);

        $this->travel(2)->days(); // J+4
        $this->artisan('creation:relancer');
        $this->assertSame(1, $this->relances());

        $this->travel(1)->days(); // J+5
        $this->artisan('creation:relancer');
        $this->artisan('creation:relancer');
        $this->assertSame(2, $this->relances());
        $this->assertSame(0, $this->alertes());

        $this->travel(2)->days(); // J+7
        $this->artisan('creation:relancer');
        $this->assertSame(1, $this->alertes());
        Mail::assertSent(DossierCreationConseillerMail::class, fn ($m) => $m->hasTo('conseil@example.test'));
        $this->assertNotNull($d->fresh()->alerte_conseiller_le);

        $this->travel(3)->days();
        $this->artisan('creation:relancer');
        $this->assertSame(2, $this->relances());
        $this->assertSame(1, $this->alertes());
        $this->assertSame(3, $d->evenements()->where('type', 'relance')->count());
    }

    public function test_compteur_remis_a_zero_au_changement_de_statut_et_pieces_manquantes(): void
    {
        $d = $this->dossier();
        $this->travel(3)->days();
        $this->artisan('creation:relancer');
        $this->assertSame(1, $this->relances());

        // Paiement validé : le dossier attend désormais les pièces, à compter de ce jour.
        $admin = User::where('email', 'conseil@example.test')->first();
        $this->actingAs($admin)->post(route('admin.creations.encaissement', $d), ['montant' => 100000]);
        $this->assertSame('paye', $d->fresh()->statut);
        $this->assertSame(0, $d->fresh()->nb_relances);

        $this->travel(1)->days();
        $this->artisan('creation:relancer');
        $this->assertSame(1, $this->relances());
        $this->travel(1)->days();
        $this->artisan('creation:relancer');
        $this->assertSame(2, $this->relances());
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'relance' && str_contains($m->donnees['manque'], 'Plan de localisation'));
    }

    public function test_aucune_relance_quand_le_dossier_attend_le_cabinet(): void
    {
        $d = $this->dossier();
        $d->forceFill(['statut' => 'paiement_en_verification'])->save();
        $this->travel(10)->days();
        $this->artisan('creation:relancer');
        $this->assertSame(0, $this->relances());
        $this->assertSame(0, $this->alertes());
    }

    public function test_simulation_n_envoie_rien(): void
    {
        $d = $this->dossier();
        $this->travel(8)->days();
        $this->artisan('creation:relancer', ['--simulation' => true])->expectsOutputToContain('simulation')->assertSuccessful();
        $this->assertSame(0, $this->relances());
        $this->assertSame(0, $this->alertes());
        $this->assertSame(0, $d->fresh()->nb_relances);

        // Rattrapage après une interruption : une seule relance, puis l'alerte.
        $this->artisan('creation:relancer');
        $this->assertSame(1, $this->relances());
        $this->assertSame(1, $this->alertes());
        $this->assertSame(2, $d->fresh()->nb_relances);
    }

    public function test_relance_du_casier_judiciaire_a_j60_une_seule_fois(): void
    {
        $d = $this->dossier();
        $d->forceFill(['statut' => 'rccm_obtenu', 'immatricule_le' => now()])->save();
        $sans = $this->dossier();
        $sans->forceFill(['statut' => 'rccm_obtenu', 'immatricule_le' => now()])->save();
        $sans->pieces()->where('cle', 'casier')->update(['statut' => 'validee']);

        $this->travel(59)->days();
        $this->artisan('creation:relancer');
        Mail::assertNotSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'relance_casier');

        $this->travel(1)->days();
        $this->artisan('creation:relancer');
        $this->travel(1)->days();
        $this->artisan('creation:relancer');
        $envoyes = Mail::sent(DossierCreationMail::class, fn ($m) => $m->evenement === 'relance_casier');
        $this->assertCount(1, $envoyes);
        $this->assertSame($d->id, $envoyes->first()->dossier->id);
        $this->assertNotNull($d->fresh()->relance_casier_le);
        $this->assertNull($sans->fresh()->relance_casier_le);
    }
}
