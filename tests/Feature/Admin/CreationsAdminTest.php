<?php

namespace Tests\Feature\Admin;

use App\Mail\DossierCreationConseillerMail;
use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Models\User;
use App\Services\CreationDossiers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Back-office des dossiers de création (spécification §4 à §6). */
class CreationsAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        config(['dck.notify_recipients' => ['equipe@dc-knowing.test']]);
        $this->admin = User::create(['name' => 'Conseillère Test', 'email' => 'conseil@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'admin']);
    }

    private function dossier(string $forme = 'sarl', array $attrs = []): DossierCreation
    {
        [$d] = app(CreationDossiers::class)->creer(array_merge([
            'forme' => $forme, 'client_nom' => 'Awa Koné', 'client_email' => 'awa@example.test', 'denomination' => 'Awa Coiffure',
        ], $attrs));

        return $d;
    }

    private function payer(DossierCreation $d): DossierCreation
    {
        $this->actingAs($this->admin)->post(route('admin.creations.encaissement', $d), ['montant' => 150000])->assertRedirect();

        return $d->fresh();
    }

    public function test_acces_refuse_sans_connexion(): void
    {
        $d = $this->dossier();
        $this->get('/admin/creations')->assertRedirect(route('admin.login'));
        $this->get('/admin/creations/'.$d->id)->assertRedirect(route('admin.login'));
        $this->post('/admin/creations/'.$d->id.'/encaissement', ['montant' => 1])->assertRedirect(route('admin.login'));
        $this->get('/admin/profil')->assertRedirect(route('admin.login'));

        $client = User::create(['name' => 'Client', 'email' => 'client@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'client']);
        $this->actingAs($client)->get('/admin/creations')->assertRedirect(route('admin.login'));
    }

    public function test_liste_filtres_et_compteurs(): void
    {
        $a = $this->dossier('sarl', ['client_nom' => 'Awa Koné']);
        $b = $this->dossier('sas', ['client_nom' => 'Brice Yao', 'client_email' => 'brice@example.test', 'denomination' => 'Yao Transport']);
        $b->forceFill(['statut' => 'devis_envoye', 'conseiller_id' => $this->admin->id])->save();

        $this->actingAs($this->admin)->get('/admin/creations')->assertOk()
            ->assertSee($a->reference)->assertSee($b->reference)->assertSee("Création d'entreprise")
            ->assertSee('Devis envoyé');
        $this->get('/admin/creations?statut=devis_envoye')->assertSee($b->reference)->assertDontSee($a->reference);
        $this->get('/admin/creations?conseiller=aucun')->assertSee($a->reference)->assertDontSee($b->reference);
        $this->get('/admin/creations?conseiller='.$this->admin->id)->assertSee($b->reference)->assertDontSee($a->reference);
        $this->get('/admin/creations?q=Transport')->assertSee($b->reference)->assertDontSee($a->reference);
        $this->get('/admin/creations?q=awa@example')->assertSee($a->reference)->assertDontSee($b->reference);
        $this->get('/admin/creations/'.$a->id)->assertOk()->assertSee('Awa Coiffure')->assertSee('Historique')->assertSee('Nouvelle demande reçue.');
    }

    public function test_attribution_du_conseiller_journalisee(): void
    {
        $d = $this->dossier();
        $autre = User::create(['name' => 'Koffi', 'email' => 'koffi@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'admin']);
        $this->actingAs($this->admin)->post(route('admin.creations.conseiller', $d), ['conseiller_id' => $autre->id])->assertSessionHas('status');
        $this->assertSame($autre->id, $d->fresh()->conseiller_id);
        $this->assertDatabaseHas('journal_activites', ['action' => 'creation.conseiller', 'cible_id' => (string) $d->id]);
        $this->assertDatabaseHas('dossier_evenements', ['dossier_id' => $d->id, 'type' => 'conseiller']);
        Mail::assertSent(DossierCreationConseillerMail::class, fn ($m) => $m->hasTo('koffi@example.test'));
    }

    public function test_publication_du_devis_change_le_statut_et_previent_le_client(): void
    {
        $d = $this->dossier();
        $this->actingAs($this->admin)->post(route('admin.creations.devis', $d), [
            'devis_montant' => 450000, 'acompte_montant' => 150000, 'devis_detail' => 'Honoraires', 'action' => 'publier',
        ])->assertRedirect(route('admin.creations.show', $d))->assertSessionHas('status');

        $d->refresh();
        $this->assertSame('devis_envoye', $d->statut);
        $this->assertNotNull($d->devis_envoye_le);
        $this->assertSame(150000, (int) $d->acompte_montant);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'devis_envoye');
        $this->assertDatabaseHas('journal_activites', ['action' => 'creation.devis_publie']);

        // Acompte supérieur au devis : refusé proprement.
        $this->post(route('admin.creations.devis', $d), ['devis_montant' => 1000, 'acompte_montant' => 5000, 'action' => 'publier'])
            ->assertSessionHas('erreur');
    }

    public function test_validation_d_un_paiement_wave(): void
    {
        $d = $this->dossier();
        $d->forceFill(['statut' => 'paiement_en_verification', 'devis_montant' => 300000])->save();
        Storage::disk('local')->put('dossiers-creation/'.$d->id.'/preuves/recu.png', 'png');
        $p = $d->paiements()->create(['mode' => 'wave', 'montant' => 100000, 'transaction_id' => 'TX-123', 'preuve_chemin' => 'dossiers-creation/'.$d->id.'/preuves/recu.png', 'preuve_nom' => 'recu.png', 'statut' => 'en_verification']);

        $this->actingAs($this->admin)->get(route('admin.creations.show', $d))->assertSee('TX-123')->assertSee('Valider');
        $this->get(route('admin.creations.paiement.preuve', [$d, $p]))->assertOk();

        $this->post(route('admin.creations.paiement.valider', [$d, $p]), ['montant' => 100000])->assertSessionHas('status');
        $p->refresh();
        $this->assertSame('valide', $p->statut);
        $this->assertSame($this->admin->id, (int) $p->traite_par);
        $this->assertNotNull($p->traite_le);
        $this->assertSame('paye', $d->fresh()->statut);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'paye' && $m->donnees['montant'] === 100000 && $m->donnees['mode_libelle'] === 'Wave');
        $this->assertSame(1, Mail::sent(DossierCreationMail::class, fn ($m) => $m->evenement === 'paye')->count());
    }

    public function test_refus_d_un_paiement_avec_motif_obligatoire(): void
    {
        $d = $this->dossier();
        $d->forceFill(['statut' => 'paiement_en_verification'])->save();
        $p = $d->paiements()->create(['mode' => 'orange_money', 'montant' => 100000, 'statut' => 'en_verification']);

        $this->actingAs($this->admin)->post(route('admin.creations.paiement.refuser', [$d, $p]), ['motif' => ''])->assertSessionHasErrors('motif');
        $this->assertSame('en_verification', $p->fresh()->statut);

        $this->post(route('admin.creations.paiement.refuser', [$d, $p]), ['motif' => 'Aucune transaction reçue'])->assertSessionHas('status');
        $this->assertSame('refuse', $p->fresh()->statut);
        $this->assertSame('Aucune transaction reçue', $p->fresh()->motif_refus);
        $this->assertSame('devis_envoye', $d->fresh()->statut);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'paiement_refuse' && $m->donnees['motif'] === 'Aucune transaction reçue');
        Mail::assertNotSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'devis_envoye');
    }

    public function test_impossible_de_deposer_au_cepici_sans_paiement_valide(): void
    {
        $d = $this->dossier();
        $this->actingAs($this->admin)->post(route('admin.creations.cepici', $d), ['cepici_numero' => 'CEP-2026-1'])
            ->assertRedirect()->assertSessionHas('erreur');
        $d->refresh();
        $this->assertSame('nouvelle', $d->statut);
        $this->assertNull($d->cepici_numero);

        // Après encaissement : le dépôt est accepté et le client est prévenu.
        $this->payer($d);
        $this->post(route('admin.creations.cepici', $d), ['cepici_numero' => ''])->assertSessionHasErrors('cepici_numero');
        $this->post(route('admin.creations.cepici', $d), ['cepici_numero' => 'CEP-2026-1'])->assertSessionHas('status');
        $this->assertSame('depose_cepici', $d->fresh()->statut);
        $this->assertSame('CEP-2026-1', $d->fresh()->cepici_numero);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'depose_cepici' && str_contains($m->render(), 'CEP-2026-1'));
    }

    public function test_encaissement_au_cabinet(): void
    {
        $d = $this->dossier();
        $this->payer($d);
        $this->assertSame('paye', $d->fresh()->statut);
        $this->assertDatabaseHas('dossier_paiements', ['dossier_id' => $d->id, 'mode' => 'cabinet', 'statut' => 'valide', 'montant' => 150000]);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'paye' && $m->donnees['mode_libelle'] === 'Au cabinet');
    }

    public function test_piece_a_refaire_avec_commentaire_obligatoire(): void
    {
        $d = $this->dossier();
        $piece = $d->pieces->firstWhere('cle', 'identite');

        $this->actingAs($this->admin)->post(route('admin.creations.piece', [$d, $piece]), ['statut' => 'a_refaire'])->assertSessionHasErrors('commentaire');
        $this->assertSame('manquante', $piece->fresh()->statut);

        $this->post(route('admin.creations.piece', [$d, $piece]), ['statut' => 'a_refaire', 'commentaire' => 'Copie illisible'])->assertSessionHas('status');
        $this->assertSame('a_refaire', $piece->fresh()->statut);
        $this->assertSame('Copie illisible', $piece->fresh()->commentaire);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'piece_a_refaire' && $m->donnees['commentaire'] === 'Copie illisible');

        // « Non concernée » est réservé aux pièces conditionnelles.
        $this->post(route('admin.creations.piece', [$d, $piece]), ['statut' => 'non_concernee'])->assertSessionHas('erreur');
    }

    public function test_pieces_completes_automatiquement_apres_la_derniere_validation(): void
    {
        $d = $this->payer($this->dossier('sarl'));
        $client = $d->pieces()->where('par', 'client')->get();
        foreach ($client as $p) {
            $this->post(route('admin.creations.piece', [$d, $p]), ['statut' => $p->condition ? 'non_concernee' : 'validee'])->assertSessionHas('status');
        }
        $this->assertSame('pieces_completes', $d->fresh()->statut);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'pieces_completes');
    }

    public function test_fichiers_des_pieces_ajoutes_et_telecharges(): void
    {
        $d = $this->dossier();
        $piece = $d->pieces->firstWhere('cle', 'plan_localisation');
        $this->actingAs($this->admin)->post(route('admin.creations.piece.fichier', [$d, $piece]), [
            'fichier' => UploadedFile::fake()->create('plan.pdf', 200, 'application/pdf'),
        ])->assertSessionHas('status');
        $piece->refresh();
        $this->assertSame('recue', $piece->statut);
        Storage::disk('local')->assertExists($piece->fichiers[0]['chemin']);
        $this->get(route('admin.creations.piece.telecharger', [$d, $piece, 0, 'telecharger' => 1]))->assertOk()->assertDownload('plan.pdf');
        $this->get(route('admin.creations.piece.telecharger', [$d, $piece, 5]))->assertNotFound();

        $this->post(route('admin.creations.piece.fichier', [$d, $piece]), ['fichier' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('fichier');
    }

    public function test_depot_du_rccm_puis_de_la_dfe(): void
    {
        $d = $this->dossier();
        $this->actingAs($this->admin)->post(route('admin.creations.document', $d), ['type' => 'rccm', 'fichier' => UploadedFile::fake()->create('rccm.pdf', 100, 'application/pdf')])
            ->assertSessionHas('erreur');
        $this->assertSame(0, $d->documents()->count());

        $this->payer($d);
        $this->post(route('admin.creations.document', $d), ['type' => 'rccm', 'fichier' => UploadedFile::fake()->create('rccm.pdf', 100, 'application/pdf')])->assertSessionHas('status');
        $d->refresh();
        $this->assertSame('rccm_obtenu', $d->statut);
        $this->assertNotNull($d->immatricule_le);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'rccm_obtenu');

        $this->post(route('admin.creations.document', $d), ['type' => 'dfe', 'fichier' => UploadedFile::fake()->create('dfe.pdf', 100, 'application/pdf')]);
        $this->assertSame('dfe_obtenue', $d->fresh()->statut);
        $this->post(route('admin.creations.document', $d), ['type' => 'statuts', 'fichier' => UploadedFile::fake()->create('statuts.pdf', 100, 'application/pdf')]);
        $this->assertSame('dfe_obtenue', $d->fresh()->statut);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'document_disponible' && $m->donnees['document'] === 'Statuts');

        $doc = $d->documents()->where('type', 'statuts')->first();
        $this->get(route('admin.creations.document.telecharger', [$d, $doc]))->assertOk();

        $this->post(route('admin.creations.cloturer', $d))->assertSessionHas('status');
        $this->assertSame('cloture', $d->fresh()->statut);
        $this->post(route('admin.creations.actes', $d))->assertSessionHas('erreur');
    }

    public function test_annulation_avec_motif(): void
    {
        $d = $this->dossier();
        $this->actingAs($this->admin)->post(route('admin.creations.annuler', $d), ['motif' => ''])->assertSessionHasErrors('motif');
        $this->post(route('admin.creations.annuler', $d), ['motif' => 'Projet abandonné'])->assertSessionHas('status');
        $this->assertSame('annule', $d->fresh()->statut);
        Mail::assertNotSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'annule');
        $this->assertDatabaseHas('dossier_evenements', ['dossier_id' => $d->id, 'statut_apres' => 'annule', 'message' => 'Dossier annulé : Projet abandonné']);
    }

    public function test_tableau_de_bord_indicateurs_creation(): void
    {
        $a = $this->dossier();
        $a->forceFill(['statut' => 'paiement_en_verification'])->save();
        $b = $this->dossier();
        $b->pieces()->first()->update(['statut' => 'recue']);
        $c = $this->dossier();
        $c->forceFill(['statut' => 'annule'])->save();

        $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('Dossiers de création en cours', $html);
        $this->assertMatchesRegularExpression('#attente=en_cours"><b>2</b>#', $html);
        $this->assertMatchesRegularExpression('#statut=paiement_en_verification"><b>1</b>#', $html);
        $this->assertMatchesRegularExpression('#attente=pieces"><b>1</b>#', $html);
        $this->get('/admin/creations?attente=pieces')->assertSee($b->reference)->assertDontSee($a->reference);
    }

    public function test_profil_du_conseiller_avec_photo_webp(): void
    {
        $this->actingAs($this->admin)->get('/admin/profil')->assertOk()->assertSee('Mon profil');
        $image = UploadedFile::fake()->image('portrait.jpg', 900, 600);
        $this->post('/admin/profil', ['name' => 'Aïcha Diallo', 'whatsapp' => '+225 07 01 02 03 04', 'photo' => $image])
            ->assertRedirect(route('admin.profil'))->assertSessionHas('status');

        $u = $this->admin->fresh();
        $this->assertSame('Aïcha Diallo', $u->name);
        $this->assertSame('+225 07 01 02 03 04', $u->whatsapp);
        $this->assertMatchesRegularExpression('#^/medias/conseillers/\d+-[a-z0-9]{10}\.webp$#', $u->photo);
        $fichier = public_path(ltrim($u->photo, '/'));
        $this->assertFileExists($fichier);
        [$l, $h, $type] = getimagesize($fichier);
        $this->assertSame([480, 480, IMAGETYPE_WEBP], [$l, $h, $type]);

        $this->post('/admin/profil', ['name' => 'Aïcha Diallo', 'whatsapp' => 'abc'])->assertSessionHasErrors('whatsapp');
        $this->post('/admin/profil', ['name' => 'Aïcha Diallo', 'retirer_photo' => 1]);
        $this->assertNull($this->admin->fresh()->photo);
        $this->assertFileDoesNotExist($fichier);
    }
}
