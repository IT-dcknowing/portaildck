<?php

namespace Tests\Feature;

use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Models\User;
use App\Services\CreationDossiers;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Socle du parcours « Création d'entreprise » : dossier, pièces, statuts, code. */
class CreationDossiersSocleTest extends TestCase
{
    use RefreshDatabase;

    private function creer(string $forme = 'sas'): array
    {
        return app(CreationDossiers::class)->creer([
            'forme' => $forme, 'client_nom' => 'Awa Test', 'client_email' => 'Awa@Example.test',
            'client_telephone' => '0700000000', 'denomination' => 'Awa Coiffure',
        ]);
    }

    public function test_dossier_cree_avec_pieces_de_la_forme_et_mail_client(): void
    {
        Mail::fake();
        [$d, $code] = $this->creer('sasu');

        $this->assertMatchesRegularExpression('/^CRE-\d{4}-00001$/', $d->reference);
        $this->assertSame('awa@example.test', $d->client_email);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $cles = $d->pieces->pluck('cle')->all();
        $this->assertContains('identite', $cles);
        $this->assertContains('dnsv', $cles);          // SASU suit la SAS : DNSV notariée
        $this->assertNotContains('certificat_residence', $cles);
        $this->assertSame('cabinet', $d->pieces->firstWhere('cle', 'statuts')->par);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'nouvelle' && $m->hasTo('awa@example.test'));

        $html = (new DossierCreationMail($d, 'nouvelle', ['code' => $code]))->render();
        $this->assertStringContainsString($code, $html);
        $this->assertStringContainsString('Préparée par le cabinet', $html);
        $this->assertStringContainsString('/creation/suivi?ref='.$d->reference, $html);
        $this->assertStringNotContainsString('—', $html);
    }

    public function test_entreprise_individuelle_et_forme_inconnue(): void
    {
        Mail::fake();
        [$ei] = $this->creer('ei');
        $this->assertContains('certificat_residence', $ei->pieces->pluck('cle')->all());
        [$autre] = $this->creer('snc');
        $this->assertSame('autre', $autre->forme);
        $this->assertNotContains('statuts', $autre->pieces->pluck('cle')->all());
    }

    public function test_code_d_acces_et_tentatives(): void
    {
        Mail::fake();
        [$d, $code] = $this->creer();
        $svc = app(CreationDossiers::class);
        $this->assertFalse($svc->verifierCode($d, '000000' === $code ? '111111' : '000000'));
        $this->assertTrue($svc->verifierCode($d->fresh(), $code));
        for ($i = 0; $i < 5; $i++) {
            $svc->verifierCode($d->fresh(), 'xxxxxx');
        }
        $this->assertFalse($svc->verifierCode($d->fresh(), $code)); // invalidé : il faut en redemander un
    }

    public function test_aucune_demarche_avant_paiement_valide(): void
    {
        Mail::fake();
        [$d] = $this->creer();
        $svc = app(CreationDossiers::class);
        try {
            $svc->changerStatut($d, 'depose_cepici');
            $this->fail('Démarche acceptée sans paiement');
        } catch (DomainException) {
        }
        $d->paiements()->create(['mode' => 'wave', 'montant' => 100000, 'statut' => 'valide']);
        $svc->changerStatut($d, 'paye', 'conseiller', User::create(['name' => 'C', 'email' => 'c@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'admin']));
        $this->assertSame('paye', $d->fresh()->statut);

        $d->pieces()->where('par', 'client')->update(['statut' => 'validee']);
        $this->assertTrue($svc->verifierPiecesCompletes($d->fresh()));
        $this->assertSame('pieces_completes', $d->fresh()->statut);
        $this->assertGreaterThanOrEqual(3, $d->evenements()->where('type', 'statut')->count());
    }

    public function test_conseiller_par_defaut(): void
    {
        Mail::fake();
        $c = User::create(['name' => 'Conseiller', 'email' => 'conseil@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'admin', 'whatsapp' => '+225 07 00 00 00 99']);
        config(['creation.conseiller_defaut' => 'conseil@example.test']);
        [$d] = $this->creer();
        $this->assertSame($c->id, $d->conseiller_id);
        $html = (new DossierCreationMail($d, 'nouvelle'))->render();
        $this->assertStringContainsString('wa.me/2250700000099', $html);
    }
}
