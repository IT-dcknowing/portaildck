<?php

namespace Tests\Feature;

use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Models\JournalActivite;
use App\Services\CreationDossiers;
use App\Services\CreationEspaceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** Parcours création, côté client : formulaire, confirmation, devis, espace « Suivi de mon dossier ». */
class CreationEspaceClientTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = [
        'formejuridique' => 'sas', 'denomination' => 'Awa Coiffure', 'capital' => '1000000', 'nombre_associes' => '2',
        'objet_social' => 'Coiffure et esthétique', 'nom' => 'Awa Koné', 'siege_social' => 'Cocody', 'ville' => 'Abidjan',
        'duree' => '99', 'email' => 'awa@exemple.ci', 'telephone' => '0700000000', 'certification' => '1',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        config(['dck.notify_recipients' => ['equipe@dc-knowing.test']]);
    }

    /** Dossier créé directement, avec son code en clair. */
    private function dossier(string $forme = 'sarl'): array
    {
        return app(CreationDossiers::class)->creer([
            'forme' => $forme, 'client_nom' => 'Awa Test', 'client_email' => 'awa@example.test', 'denomination' => 'Awa SARL',
        ]);
    }

    /** Ouvre la session de suivi du dossier (connexion par code). */
    private function connecter(DossierCreation $d, string $code): void
    {
        $this->post('/creation/suivi/connexion', ['reference' => $d->reference, 'code' => $code])
            ->assertRedirect('/creation/suivi?ref='.$d->reference);
    }

    private function publierDevis(DossierCreation $d): void
    {
        $d->forceFill(['devis_montant' => 300000, 'acompte_montant' => 150000, 'devis_detail' => 'Rédaction des statuts', 'devis_envoye_le' => now(), 'statut' => 'devis_envoye'])->save();
    }

    // ── Formulaire et confirmation ───────────────────────────────────

    public function test_formulaire_ouvre_un_dossier_et_affiche_la_confirmation(): void
    {
        $this->from('/creation')->post('/creation', self::FORM)->assertRedirect('/creation/confirmation');

        $d = DossierCreation::sole();
        $this->assertSame(['sas', 'formulaire', 'nouvelle'], [$d->forme, $d->source, $d->statut]);
        $this->assertNotNull($d->demande_id);
        $this->assertSame('Coiffure et esthétique', $d->formulaire['objet_social']);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'nouvelle');

        $html = $this->get('/creation/confirmation')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee($d->reference)
            ->assertSee('data-dck-lead-success="creation"', false)
            ->assertSee('Préparée par le cabinet, vous la signez.')
            ->assertSee('Déclaration notariée de souscription')       // SAS : DNSV
            ->assertSee('Numéro communiqué par votre conseiller.')     // pas de numéro Wave configuré
            ->assertSee('Suivre mon dossier')
            ->assertSee('/creation/suivi?ref='.$d->reference, false)
            ->getContent();
        $this->assertStringNotContainsString('—', $html);

        // Juste après la soumission, l'espace de suivi est ouvert sans code.
        $this->get('/creation/suivi?ref='.$d->reference)->assertOk()->assertSee('Mes pièces');
    }

    public function test_confirmation_inaccessible_sans_soumission(): void
    {
        $this->get('/creation/confirmation')->assertRedirect('/creation');
    }

    public function test_echec_du_dossier_ne_perd_pas_la_demande(): void
    {
        $this->mock(CreationDossiers::class, fn ($m) => $m->shouldReceive('creer')->andThrow(new RuntimeException('panne')));

        $this->from('/creation')->post('/creation', self::FORM)->assertRedirect('/creation')->assertSessionHas('success');
        $this->assertDatabaseHas('demandes', ['type' => 'creation']);
        $this->assertTrue(JournalActivite::where('action', 'creation.dossier')->where('resultat', 'erreur')->exists());
    }

    public function test_formes_et_validation_adaptee(): void
    {
        // Entreprise individuelle : ni capital, ni associés, ni durée.
        $ei = array_diff_key(self::FORM, array_flip(['capital', 'nombre_associes', 'duree'])) + ['formejuridique' => 'ei'];
        $ei['formejuridique'] = 'ei';
        $this->from('/creation')->post('/creation', $ei)->assertRedirect('/creation/confirmation');
        $this->assertSame('ei', DossierCreation::sole()->forme);

        // SARLU : un seul associé.
        $this->from('/creation')->post('/creation', ['formejuridique' => 'sarlu', 'nombre_associes' => '3'] + self::FORM)
            ->assertRedirect('/creation')->assertSessionHasErrors('nombre_associes');
        $this->from('/creation')->post('/creation', ['formejuridique' => 'xyz'] + self::FORM)->assertSessionHasErrors('formejuridique');
    }

    // ── Devis « formalisation » ──────────────────────────────────────

    public function test_devis_formalisation_ouvre_un_dossier(): void
    {
        $r = $this->postJson('/quote/submit', [
            'id' => 'DEV-1797220851195', 'client' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'tel' => '0700000000',
            'entreprise' => 'Awa Coiffure', 'forme' => 'SARL', 'offre' => 'Assistance à la Formalisation', 'offre_id' => 'presta-formalisation',
        ])->assertOk()->assertJsonPath('success', true);

        $d = DossierCreation::sole();
        $this->assertSame(['devis', 'DEV-1797220851195', 'sarl'], [$d->source, $d->devis_reference, $d->forme]);
        $this->assertNotNull($d->demande_id);
        $r->assertJsonPath('dossier.reference', $d->reference)
            ->assertJsonPath('dossier.suivi_url', CreationDossiers::lienSuivi($d));

        // Forme absente ou inconnue : « autre ».
        $this->postJson('/quote/submit', ['client' => 'B', 'email' => 'b@exemple.ci', 'offre' => 'Assistance à la Formalisation'])->assertOk();
        $this->assertSame('autre', DossierCreation::latest('id')->first()->forme);
    }

    public function test_les_autres_devis_ne_changent_pas(): void
    {
        $this->postJson('/quote/submit', ['client' => 'Awa', 'email' => 'awa@exemple.ci', 'offre' => 'Formule Croissance', 'offre_id' => 'croissance'])
            ->assertOk()->assertJsonMissingPath('dossier');
        $this->assertSame(0, DossierCreation::count());
    }

    // ── Connexion ────────────────────────────────────────────────────

    public function test_connexion_par_code_bon_mauvais_expire(): void
    {
        [$d, $code] = $this->dossier();

        $this->get('/creation/suivi?ref='.$d->reference)->assertOk()->assertSee('Ouvrir mon dossier')->assertDontSee('Mes pièces');

        $faux = $code === '000000' ? '111111' : '000000';
        $this->post('/creation/suivi/connexion', ['reference' => $d->reference, 'code' => $faux])->assertSessionHas('error');
        $this->get('/creation/suivi?ref='.$d->reference)->assertDontSee('Mes pièces');

        $this->connecter($d, $code);
        $this->get('/creation/suivi?ref='.$d->reference)->assertOk()->assertSee('Mes pièces')->assertSee('Mon conseiller', false)
            ->assertHeader('Cache-Control', 'no-store, private');

        // Déconnexion, puis code expiré.
        $this->post('/creation/suivi/deconnexion')->assertRedirect('/creation/suivi');
        $this->get('/creation/suivi?ref='.$d->reference)->assertDontSee('Mes pièces');
        $d->forceFill(['code_expire_le' => now()->subMinute()])->save();
        $this->post('/creation/suivi/connexion', ['reference' => $d->reference, 'code' => $code])->assertSessionHas('error');
    }

    public function test_connexion_limitee_en_frequence(): void
    {
        [$d] = $this->dossier();
        for ($i = 0; $i < 10; $i++) {
            $this->post('/creation/suivi/connexion', ['reference' => $d->reference, 'code' => '123456'])->assertRedirect();
        }
        $this->post('/creation/suivi/connexion', ['reference' => $d->reference, 'code' => '123456'])->assertStatus(429);
    }

    public function test_nouveau_code_message_neutre(): void
    {
        [$d] = $this->dossier();
        $inconnue = $this->post('/creation/suivi/code', ['reference' => 'CRE-2026-99999'])->assertSessionHas('success')->getSession()->get('success');
        $connue = $this->post('/creation/suivi/code', ['reference' => strtolower($d->reference)])->assertSessionHas('success')->getSession()->get('success');
        $this->assertSame($inconnue, $connue);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'code');

        // Limitation : un seul nouveau code toutes les 2 minutes pour une référence.
        $this->post('/creation/suivi/code', ['reference' => $d->reference])->assertSessionHas('success');
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'code', 1);
    }

    public function test_pages_de_suivi_sans_script_tiers(): void
    {
        config(['analytics.gtm_container_id' => 'GTM-TEST123']);
        [$d, $code] = $this->dossier();
        $this->get('/creation/suivi?ref='.$d->reference)->assertOk()->assertDontSee('googletagmanager', false)->assertDontSee('analytics.js', false)
            ->assertSee('noindex,nofollow', false);
        $this->connecter($d, $code);
        $this->get('/creation/suivi?ref='.$d->reference)->assertOk()->assertDontSee('googletagmanager', false)->assertDontSee('dck-consent', false);
    }

    // ── Blocs de l'espace ────────────────────────────────────────────

    public function test_quatre_questions_passent_le_dossier_en_infos_completees(): void
    {
        [$d, $code] = $this->dossier('sarl');
        $this->connecter($d, $code);

        $this->post('/creation/suivi/infos', ['nombre_associes' => 1, 'activite' => 'Salon de coiffure', 'local' => 'bail', 'nom_souhaite' => 'Awa', 'nom_variante_1' => 'Awa CI'])
            ->assertSessionHasErrors('nom_variante_2');
        $this->post('/creation/suivi/infos', [
            'nombre_associes' => 1, 'activite' => 'Salon de coiffure', 'local' => 'bail',
            'nom_souhaite' => 'Awa', 'nom_variante_1' => 'Awa CI', 'nom_variante_2' => 'Awa Beauté',
        ])->assertRedirect('/creation/suivi?ref='.$d->reference.'#infos');

        $d->refresh();
        $this->assertSame('infos_completees', $d->statut);
        $this->assertSame('bail', $d->infos['local']);
        $this->assertSame([1, 'Awa CI', 'Awa Beauté'], [$d->infos['nombre_associes'], $d->infos['nom_variante_1'], $d->infos['nom_variante_2']]);
        Mail::assertSent(DossierCreationMail::class, fn ($m) => $m->evenement === 'infos_completees');
        $this->get('/creation/suivi?ref='.$d->reference)->assertSee('la forme adaptée est la SARLU');
    }

    public function test_accepter_le_devis(): void
    {
        [$d, $code] = $this->dossier();
        $this->connecter($d, $code);

        $this->get('/creation/suivi?ref='.$d->reference)->assertSee('Votre devis est en préparation');
        $this->post('/creation/suivi/devis/accepter')->assertSessionHas('error');
        $this->assertNull($d->fresh()->devis_accepte_le);

        $this->publierDevis($d);
        $this->get('/creation/suivi?ref='.$d->reference)->assertSee('300 000 F CFA')->assertSee('150 000 F CFA')->assertSee('RCCM : 10 000 F')->assertSee('Accepter le devis');
        $this->post('/creation/suivi/devis/accepter')->assertSessionHas('success');
        $this->assertNotNull($d->fresh()->devis_accepte_le);
        $this->assertTrue($d->evenements()->where('type', 'devis')->exists());
    }

    public function test_paiement_wave_avec_preuve_passe_en_verification(): void
    {
        [$d, $code] = $this->dossier();
        $this->connecter($d, $code);
        $this->publierDevis($d);

        $this->post('/creation/suivi/paiement/preuve', [
            'mode' => 'wave', 'transaction_id' => 'TX-123', 'preuve' => UploadedFile::fake()->image('capture.png', 400, 800),
        ])->assertSessionHas('success');

        $p = $d->paiements()->sole();
        $this->assertSame(['wave', 'en_verification', 150000, 'TX-123'], [$p->mode, $p->statut, $p->montant, $p->transaction_id]);
        Storage::disk('local')->assertExists($p->preuve_chemin);
        $this->assertStringStartsWith('dossiers-creation/'.$d->id.'/paiements/', $p->preuve_chemin);
        $this->assertSame('paiement_en_verification', $d->fresh()->statut);
        $this->get('/creation/suivi?ref='.$d->reference)->assertSee('Paiement reçu, en cours de vérification');

        // Refusé : motif affiché, nouveau dépôt possible.
        $p->forceFill(['statut' => 'refuse', 'motif_refus' => 'Montant incomplet'])->save();
        $this->get('/creation/suivi?ref='.$d->reference)->assertSee('Montant incomplet')->assertSee('Envoyer ma preuve de paiement');
        $this->post('/creation/suivi/paiement/preuve', ['mode' => 'orange_money', 'preuve' => UploadedFile::fake()->create('recu.pdf', 200, 'application/pdf')])
            ->assertSessionHas('success');
        $this->assertSame(2, $d->paiements()->count());
    }

    public function test_paiement_au_cabinet(): void
    {
        [$d, $code] = $this->dossier();
        $this->connecter($d, $code);
        $this->publierDevis($d);
        $this->post('/creation/suivi/paiement/cabinet')->assertSessionHas('success');
        $this->assertSame('paiement_prevu_cabinet', $d->fresh()->statut);
        $this->assertSame('prevu', $d->paiements()->sole()->statut);
        $this->get('/creation/suivi?ref='.$d->reference)->assertSee('Prendre rendez-vous')->assertSee('Vous avez choisi de régler au cabinet');
    }

    public function test_depot_de_piece_et_fichiers_refuses(): void
    {
        [$d, $code] = $this->dossier('sarl');
        $this->connecter($d, $code);
        $identite = $d->pieces()->where('cle', 'identite')->sole();

        $this->post('/creation/suivi/pieces/'.$identite->id, ['fichiers' => [UploadedFile::fake()->create('cni.pdf', 300, 'application/pdf')]])
            ->assertSessionHas('success');
        $identite->refresh();
        $this->assertSame('recue', $identite->statut);
        Storage::disk('local')->assertExists($identite->fichiers[0]['chemin']);
        $this->assertSame('cni.pdf', $identite->fichiers[0]['nom']);
        $this->assertTrue($d->evenements()->where('type', 'piece')->exists());

        // Extension autorisée mais vrai contenu texte : refusé.
        $faux = tempnam(sys_get_temp_dir(), 'dck');
        file_put_contents($faux, "<?php echo 'pas un pdf';");
        $plan = $d->pieces()->where('cle', 'plan_localisation')->sole();
        $this->post('/creation/suivi/pieces/'.$plan->id, ['fichiers' => [new UploadedFile($faux, 'plan.pdf', 'application/pdf', null, true)]])
            ->assertSessionHasErrors('fichiers.0');
        $this->post('/creation/suivi/pieces/'.$plan->id, ['fichiers' => [UploadedFile::fake()->create('plan.exe', 10, 'application/x-msdownload')]])
            ->assertSessionHasErrors('fichiers.0');
        $this->post('/creation/suivi/pieces/'.$plan->id, ['fichiers' => [UploadedFile::fake()->create('gros.pdf', 10241, 'application/pdf')]])
            ->assertSessionHasErrors('fichiers.0');
        $this->assertSame('manquante', $plan->fresh()->statut);

        // Pièce préparée par le cabinet : pas de dépôt client.
        $statuts = $d->pieces()->where('cle', 'statuts')->sole();
        $this->post('/creation/suivi/pieces/'.$statuts->id, ['fichiers' => [UploadedFile::fake()->create('s.pdf', 10, 'application/pdf')]])->assertSessionHas('error');
        $this->assertSame('manquante', $statuts->fresh()->statut);
    }

    public function test_acces_a_un_autre_dossier_refuse(): void
    {
        [$a, $codeA] = $this->dossier();
        [$b] = $this->dossier();
        $this->connecter($a, $codeA);

        $this->get('/creation/suivi?ref='.$b->reference)->assertOk()->assertSee('Ouvrir mon dossier')->assertDontSee($b->denomination.'</h1>', false);
        $pieceB = $b->pieces()->where('par', 'client')->first();
        $this->post('/creation/suivi/pieces/'.$pieceB->id, ['fichiers' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])->assertNotFound();
        $this->assertSame('manquante', $pieceB->fresh()->statut);

        // Sans session : aucune action possible.
        $this->post('/creation/suivi/deconnexion');
        $this->post('/creation/suivi/infos', ['nombre_associes' => 2])->assertForbidden();
        $this->post('/creation/suivi/devis/accepter')->assertForbidden();
    }

    public function test_documents_telechargeables_seulement_avec_la_session(): void
    {
        [$a, $codeA] = $this->dossier();
        [$b] = $this->dossier();
        Storage::disk('local')->put('dossiers-creation/'.$a->id.'/documents/rccm.pdf', '%PDF-1.4 rccm');
        Storage::disk('local')->put('dossiers-creation/'.$b->id.'/documents/rccm.pdf', '%PDF-1.4 rccm b');
        $docA = $a->documents()->create(['type' => 'rccm', 'libelle' => 'RCCM', 'chemin' => 'dossiers-creation/'.$a->id.'/documents/rccm.pdf', 'nom' => 'RCCM.pdf']);
        $docB = $b->documents()->create(['type' => 'rccm', 'libelle' => 'RCCM', 'chemin' => 'dossiers-creation/'.$b->id.'/documents/rccm.pdf', 'nom' => 'RCCM-B.pdf']);

        $this->get('/creation/suivi/documents/'.$docA->id)->assertForbidden();

        $this->connecter($a, $codeA);
        $this->get('/creation/suivi?ref='.$a->reference)->assertSee('RCCM.pdf')->assertSee('/creation/suivi/documents/'.$docA->id, false);
        $r = $this->get('/creation/suivi/documents/'.$docA->id)->assertOk();
        $this->assertStringContainsString('RCCM.pdf', (string) $r->headers->get('content-disposition'));
        $this->get('/creation/suivi/documents/'.$docB->id)->assertNotFound();
    }

    public function test_barre_d_avancement_fusionne_les_paiements(): void
    {
        [$d] = $this->dossier();
        $d->statut = 'paiement_en_verification';
        $etapes = CreationEspaceClient::etapes($d);
        $cles = array_column($etapes, 'cle');
        $this->assertContains('paiement', $cles);
        $this->assertNotContains('paiement_prevu_cabinet', $cles);
        $this->assertNotContains('annule', $cles);
        $courante = collect($etapes)->firstWhere('etat', 'courant');
        $this->assertSame(['paiement', 'Paiement en vérification'], [$courante['cle'], $courante['libelle']]);
        $this->assertSame('fait', $etapes[0]['etat']);
    }
}
