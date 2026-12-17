<?php

namespace Tests\Feature\Admin;

use App\Models\Demande;
use App\Models\JournalActivite;
use App\Models\User;
use App\Services\EnregistreurDemandes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Module « Demandes » : chaque soumission publique est conservée intégralement,
 * consultable, filtrable et exportable par un administrateur.
 */
class DemandesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['dck.notify_recipients' => ['equipe@dc-knowing.test']]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Test', 'email' => 'admin@example.test',
            'password' => 'motdepasse-solide-12', 'role' => 'admin',
        ]);
    }

    private function demande(array $attrs = []): Demande
    {
        return Demande::create(array_merge([
            'reference' => Demande::prochaineReference(),
            'type' => 'contact',
            'type_libelle' => 'Demande de contact',
            'offre_cle' => 'contact',
            'offre_libelle' => 'Demande de contact',
            'nom' => 'Awa Koné',
            'email' => 'awa@exemple.ci',
            'payload' => ['nom' => 'Awa Koné', 'email' => 'awa@exemple.ci'],
        ], $attrs));
    }

    // ── Capture à la soumission ──────────────────────────────────────────

    public function test_soumission_publique_conservee_avec_toutes_ses_reponses_et_la_provenance(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 10:15:42', 'Africa/Abidjan'));

        // Arrivée depuis une campagne : provenance mémorisée en session.
        $this->withHeader('Referer', 'https://www.google.com/')
            ->get('/?utm_source=facebook&utm_medium=cpc&utm_campaign=jpo-2026&utm_term=cga&utm_content=visuel-a&fbclid=FB123')
            ->assertOk();

        $this->withHeader('Referer', 'http://localhost/nos-offres')->postJson('/contact/submit', [
            '_token' => 'jeton',
            'nom' => 'Awa Koné',
            'email' => 'awa@exemple.ci',
            'telephone' => '+225 07 00 00 00 00',
            'entreprise' => 'ACME CI',
            'service' => 'Accompagnement fiscal',
            'besoin' => "Ligne 1\nLigne 2",
            'champ_personnalise' => 'Réponse conditionnelle',
            'options' => ['a' => 'Option A', 'b' => ['x' => 1]],
            'password' => 'secret',
        ])->assertOk()->assertJson(['success' => true]);

        $d = Demande::sole();
        $this->assertMatchesRegularExpression('/^DEM-2026-\d{5}$/', $d->reference);
        $this->assertSame('contact', $d->type);
        $this->assertSame('Accompagnement fiscal', $d->offre_libelle);
        $this->assertSame(['Awa Koné', 'ACME CI', 'awa@exemple.ci', '+225 07 00 00 00 00'], [$d->nom, $d->entreprise, $d->email, $d->telephone]);
        $this->assertSame('Réponse conditionnelle', $d->payload['champ_personnalise']);
        $this->assertSame(['a' => 'Option A', 'b' => ['x' => 1]], $d->payload['options']);
        $this->assertArrayNotHasKey('_token', $d->payload);
        $this->assertArrayNotHasKey('password', $d->payload);
        $this->assertSame('Service souhaité', $d->libelles['service']);
        $this->assertSame('http://localhost/nos-offres', $d->page_envoi);
        $this->assertSame(['facebook', 'cpc', 'jpo-2026', 'cga', 'visuel-a', 'FB123'], [$d->utm_source, $d->utm_medium, $d->utm_campaign, $d->utm_term, $d->utm_content, $d->fbclid]);
        $this->assertStringContainsString('utm_source=facebook', $d->page_arrivee);
        $this->assertSame('https://www.google.com/', $d->referer);
        $this->assertNull($d->lu_le);

        // Journal du formulaire : référence, sans donnée personnelle.
        $j = JournalActivite::where('action', 'formulaire.contact')->sole();
        $this->assertSame('succes', $j->resultat);
        $this->assertSame($d->reference, $j->cible_id);
        $this->assertStringNotContainsString('awa', strtolower(json_encode($j->toArray())));

        // Fiche détaillée dans l'administration.
        $this->actingAs($this->admin());
        $this->get(route('admin.demandes.show', $d))->assertOk()
            ->assertSee($d->reference)
            ->assertSee('Service souhaité')->assertSee('Accompagnement fiscal')
            ->assertSee('champ_personnalise')->assertSee('Réponse conditionnelle')
            ->assertSee('Option A')
            ->assertSee('11/12/2026 à 10:15:42')
            ->assertSee('jpo-2026')->assertSee('http://localhost/nos-offres');

        $this->assertNotNull($d->fresh()->lu_le);
        $this->assertTrue(JournalActivite::where('action', 'demande.consultation')->where('cible_libelle', $d->reference)->exists());
    }

    public function test_formulaire_avec_enregistrement_historique_lie_et_fichier_decrit(): void
    {
        $this->from('/creation')->post('/creation', [
            'formejuridique' => 'sarl', 'denomination' => 'ACME SARL', 'capital' => '1000000', 'nombre_associes' => '2',
            'objet_social' => 'Commerce général', 'nom' => 'Awa Koné', 'siege_social' => 'Cocody', 'ville' => 'Abidjan',
            'duree' => '99', 'email' => 'awa@exemple.ci', 'telephone' => '0700000000', 'certification' => '1',
            'justificatif' => UploadedFile::fake()->create('statuts.pdf', 120, 'application/pdf'),
        ])->assertRedirect('/creation/confirmation'); // dossier de création ouvert (tests/Feature/CreationEspaceClientTest.php)

        $d = Demande::sole();
        $this->assertSame('creation', $d->type);
        $this->assertSame('entreprises', $d->origine_table);
        $this->assertSame((string) DB::table('entreprises')->value('id'), $d->origine_id);
        $this->assertSame('ACME SARL', $d->entreprise);
        $this->assertSame('1', $d->payload['certification']);
        $this->assertSame('statuts.pdf', $d->payload['justificatif']['nom']);
        $this->assertTrue($d->payload['justificatif']['_fichier']);
        $this->assertGreaterThan(0, $d->payload['justificatif']['taille']);
    }

    public function test_devis_rapproche_du_catalogue_des_offres(): void
    {
        $this->postJson('/quote/submit', [
            'client' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'offre' => 'Formule Croissance', 'montant' => 250000,
        ])->assertOk();

        $d = Demande::sole();
        $this->assertSame(['devis', 'croissance', 'Formule Croissance'], [$d->type, $d->offre_cle, $d->offre_libelle]);
        $this->assertSame('Awa Koné', $d->nom);
    }

    public function test_inscription_evenement_et_rappel_assistant_conserves(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00', 'Africa/Abidjan'));
        $this->postJson('/actualites/journees-portes-ouvertes-2026/inscription', [
            'jour' => '17', 'nom' => 'Awa Koné', 'email' => 'awa@exemple.ci', 'telephone' => '0700000000',
        ])->assertOk();
        $this->postJson('/api/callback', ['nom' => 'Koffi', 'telephone' => '+225 07 00 00 00 01'])->assertOk();

        $evt = Demande::where('type', 'evenement')->sole();
        $this->assertSame('evenement-journees-portes-ouvertes-2026', $evt->offre_cle);
        $this->assertSame('journees-portes-ouvertes-2026', $evt->payload['evenement']);
        $this->assertStringContainsString('Jeudi 17', $evt->payload['creneau']);
        $this->assertSame('inscriptions_evenements', $evt->origine_table);

        $rappel = Demande::where('type', 'rappel')->sole();
        $this->assertSame(['Koffi', '+225 07 00 00 00 01'], [$rappel->nom, $rappel->telephone]);
    }

    public function test_adhesion_cga_enregistree_a_l_emission_du_ticket_seulement(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00', 'Africa/Abidjan'));
        Storage::fake('local');
        $e1 = [
            'raison_sociale' => 'ACME CI', 'sigle' => 'ACI', 'forme_juridique' => 'SARL', 'capital' => '1 000 000',
            'rccm' => 'CI-ABJ-2024-B-12345', 'ncc' => '2412345 A', 'siege_commune' => 'Cocody',
            'siege_section' => 'AB', 'siege_parcelle' => '12', 'telephone' => '+225 07 11 22 33 44', 'email' => 'gerance@acme.ci',
        ];
        $e2 = [
            'activites' => 'Négoce', 'code_activite' => '4651', 'date_debut_activite' => '2024-01-15',
            'chiffre_affaires' => '30 000 000', 'regime' => 'reel_simplifie', 'cdi' => 'Cocody', 'exercice_comptable' => '01-12',
        ];
        $e3 = ['signataire_nom' => 'Awa Koné', 'signataire_qualite' => 'Gérante', 'nb_salaries' => '4'];
        $json = fn (int $n, array $data) => $this->withHeaders(['Accept' => 'application/json'])->post("/cga/inscription/etape/{$n}", $data);

        $json(1, $e1)->assertOk();
        $json(2, $e2)->assertOk();
        $json(3, $e3)->assertOk();
        $json(4, ['pieces' => [
            'rccm' => UploadedFile::fake()->create('rccm.pdf', 200, 'application/pdf'),
            'statuts' => UploadedFile::fake()->create('statuts.pdf', 300, 'application/pdf'),
            'piece_identite' => UploadedFile::fake()->image('cni.jpg', 600, 400),
            'dfe' => UploadedFile::fake()->image('dfe.png', 600, 800),
        ]])->assertOk();
        $this->assertSame(0, Demande::count(), 'Aucune demande pendant les étapes (brouillon).');

        $this->post('/cga/inscription', $e1 + $e2 + $e3 + ['accepte_contrat' => '1', 'accepte_frais' => '1', 'consentement_donnees' => '1'])
            ->assertRedirect();

        $d = Demande::sole();
        $this->assertSame(['cga', 'cga', 'ACME CI', 'Awa Koné'], [$d->type, $d->offre_cle, $d->entreprise, $d->nom]);
        $this->assertSame('adhesion_requests', $d->origine_table);
        $this->assertSame('Négoce', $d->payload['activites']);
        $this->assertMatchesRegularExpression('/^TCK-CGA-2026-\d{4}$/', $d->payload['ticket']['reference']);
        $this->assertSame('rccm.pdf', $d->payload['pieces']['rccm']['nom']);
        $this->assertStringStartsWith('local:adhesions-cga/', $d->payload['pieces']['rccm']['stockage']);
        $this->assertArrayNotHasKey('ip', $d->payload);
    }

    public function test_un_echec_d_enregistrement_ne_bloque_pas_le_visiteur_et_est_journalise(): void
    {
        Schema::drop('demandes');

        $this->postJson('/contact/submit', ['nom' => 'Awa Koné', 'email' => 'awa@exemple.ci'])
            ->assertOk()->assertJson(['success' => true]);

        $j = JournalActivite::where('action', 'formulaire.contact')->sole();
        $this->assertSame('erreur', $j->resultat);
        $this->assertStringContainsString('Demande non enregistrée', $j->message);
        $this->assertStringNotContainsString('awa@exemple.ci', $j->message);
        $this->assertTrue(JournalActivite::where('categorie', 'technique')->where('action', 'demande.enregistrement')->exists());
    }

    public function test_message_d_erreur_sans_adresse_email(): void
    {
        $msg = EnregistreurDemandes::messageSansDonnees(new \RuntimeException('Refus du serveur pour <awa@exemple.ci>'));
        $this->assertStringNotContainsString('awa@exemple.ci', $msg);
    }

    public function test_la_provenance_n_est_pas_capturee_sans_parametre(): void
    {
        $this->get('/')->assertOk();
        $this->assertNull(session('dck_provenance'));
        $this->get('/?gclid=G-1')->assertOk();
        $this->assertSame('G-1', session('dck_provenance.gclid'));
        $this->assertNull(session('dck_provenance.referer'));
    }

    // ── Administration ───────────────────────────────────────────────────

    public function test_acces_refuse_sans_connexion_ou_sans_role_admin(): void
    {
        $d = $this->demande();
        foreach (['/admin/demandes', '/admin/demandes/export', '/admin/demandes/'.$d->id] as $url) {
            $this->get($url)->assertRedirect('/admin/connexion');
        }
        $this->post('/admin/demandes/'.$d->id.'/non-lue')->assertRedirect('/admin/connexion');

        $visiteur = User::create(['name' => 'Client', 'email' => 'client@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'client']);
        $this->actingAs($visiteur)->get('/admin/demandes')->assertRedirect('/admin/connexion');
        $this->assertNull($d->fresh()->lu_le);
    }

    public function test_liste_recherche_et_filtres(): void
    {
        $this->actingAs($this->admin());
        $a = $this->demande(['nom' => 'Awa Koné', 'type' => 'contact', 'offre_cle' => 'contact', 'payload' => ['besoin' => 'Comptabilité générale']]);
        $b = $this->demande(['nom' => 'Koffi Yao', 'type' => 'devis', 'offre_cle' => 'croissance', 'offre_libelle' => 'Formule Croissance']);
        $c = $this->demande(['nom' => 'Ancienne Cliente', 'type' => 'creation', 'offre_cle' => 'creation']);
        $c->forceFill(['created_at' => Carbon::parse('2026-01-05 12:00', 'Africa/Abidjan'), 'lu_le' => now()])->save();

        $this->get('/admin/demandes')->assertOk()
            ->assertSee($a->reference)->assertSee($b->reference)->assertSee($c->reference)
            ->assertSee('<tr class="a-non-lu">', false);

        $this->get('/admin/demandes?q=Koffi')->assertSee($b->reference)->assertDontSee($a->reference);
        $this->get('/admin/demandes?q=Comptabilité')->assertSee($a->reference)->assertDontSee($b->reference);
        $this->get('/admin/demandes?type=devis')->assertSee($b->reference)->assertDontSee($a->reference);
        $this->get('/admin/demandes?offre=croissance')->assertSee($b->reference)->assertDontSee($c->reference);
        $this->get('/admin/demandes?du=2026-01-01&au=2026-01-31')->assertSee($c->reference)->assertDontSee($a->reference);
        $this->get('/admin/demandes?etat=lu')->assertSee($c->reference)->assertDontSee($a->reference);
        $this->get('/admin/demandes?etat=non_lu')->assertSee($a->reference)->assertDontSee($c->reference);
    }

    public function test_pagination(): void
    {
        $this->actingAs($this->admin());
        for ($i = 0; $i < 30; $i++) {
            $this->demande();
        }
        $this->get('/admin/demandes')->assertOk()->assertSee('Page 1 sur 2')->assertSee('30 demande(s)');
        $this->get('/admin/demandes?page=2')->assertOk()->assertSee('Page 2 sur 2');
    }

    public function test_marquer_non_lue(): void
    {
        $this->actingAs($this->admin());
        $d = $this->demande();
        $this->get(route('admin.demandes.show', $d))->assertOk();
        $this->assertNotNull($d->fresh()->lu_le);

        $this->post(route('admin.demandes.non-lue', $d))->assertRedirect(route('admin.demandes.index'))->assertSessionHas('status');
        $this->assertNull($d->fresh()->lu_le);
        $this->assertTrue(JournalActivite::where('action', 'demande.non_lue')->exists());
    }

    public function test_affichage_des_anciennes_demandes_avec_libelles_instantanes(): void
    {
        $this->actingAs($this->admin());
        $d = $this->demande([
            'payload' => ['ancien_champ' => 'Valeur ancienne', 'inconnu' => 'Brut', 'liste' => ['un', 'deux']],
            'libelles' => ['ancien_champ' => 'Ancien libellé du champ'],
        ]);
        $this->get(route('admin.demandes.show', $d))->assertOk()
            ->assertSee('Ancien libellé du champ')->assertSee('Valeur ancienne')
            ->assertSee('inconnu')->assertSee('Brut')->assertSee('deux');
    }

    public function test_export_csv_respecte_les_filtres_et_est_journalise(): void
    {
        $this->actingAs($this->admin());
        $this->demande(['nom' => 'Awa Koné', 'type' => 'contact', 'utm_source' => 'google', 'payload' => ['besoin' => 'Fiscalité ; TVA']]);
        $this->demande(['nom' => '=HYPERLINK("x")', 'type' => 'devis']);

        $res = $this->get('/admin/demandes/export?type=contact');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=demandes-', $res->headers->get('Content-Disposition'));
        $csv = $res->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lignes = array_values(array_filter(explode("\n", substr($csv, 3))));
        $this->assertCount(2, $lignes, 'En-tête + une demande filtrée.');
        $entete = str_getcsv($lignes[0], ';');
        $this->assertSame('Référence', $entete[0]);
        $this->assertContains('utm_source', $entete);
        $this->assertContains('Réponses complètes (JSON)', $entete);
        $ligne = str_getcsv($lignes[1], ';');
        $this->assertSame('Awa Koné', $ligne[array_search('Nom', $entete)]);
        $this->assertSame('google', $ligne[array_search('utm_source', $entete)]);
        $this->assertSame(['besoin' => 'Fiscalité ; TVA'], json_decode($ligne[array_search('Réponses complètes (JSON)', $entete)], true));

        $j = JournalActivite::where('action', 'demandes.export')->sole();
        $this->assertSame('1 demande(s) exportée(s).', $j->message);
        $this->assertSame(['type' => 'contact'], $j->details['filtres']);

        // Formule neutralisée pour Excel.
        $tout = $this->get('/admin/demandes/export')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $tout);
    }

    // ── Import des anciennes tables ──────────────────────────────────────

    public function test_import_des_anciennes_soumissions_sans_doublon(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'u@example.test', 'password' => 'motdepasse-solide-12']);
        $entrepriseId = DB::table('entreprises')->insertGetId([
            'forme_juridique' => 'sarl', 'denomination_sociale' => 'Vieille SARL', 'nom_representant' => 'Jean Dupont',
            'email' => 'jean@exemple.ci', 'telephone' => '0102030405', 'objet_social' => 'Négoce',
            'capital_social' => 1000000, 'nombre_associes' => 2, 'siege_social' => 'Plateau', 'ville' => 'abidjan', 'duree_entreprise' => 99,
            'created_at' => '2025-09-01 10:00:00', 'updated_at' => '2025-09-01 10:00:00',
        ]);
        DB::table('demande_entreprises')->insert([
            'entreprise_id' => $entrepriseId, 'user_id' => $user->id, 'statut' => 'soumise',
            'date_soumission' => '2025-09-01 10:00:00', 'created_at' => '2025-09-01 10:00:00', 'updated_at' => '2025-09-01 10:00:00',
        ]);
        DB::table('radiations')->insert([
            'company_name' => 'Fermée SA', 'siret' => 'CI-ABJ-1', 'reason' => 'Cessation', 'date_radiation' => '2025-10-01',
            'contact_name' => 'Marie', 'contact_email' => 'marie@exemple.ci', 'contact_phone' => '0505',
            'created_at' => '2025-09-15 08:00:00', 'updated_at' => '2025-09-15 08:00:00',
        ]);
        DB::table('client_cga')->insert([
            'nom' => 'Ancien Client', 'entreprise' => 'Boutique CI', 'email' => 'boutique@exemple.ci', 'services' => 'Tenue comptable',
            'created_at' => '2025-08-01 09:00:00', 'updated_at' => '2025-08-01 09:00:00',
        ]);
        DB::table('inscriptions_evenements')->insert([
            'evenement' => 'journees-portes-ouvertes-2026', 'jour' => '16', 'nom' => 'Invité', 'email' => 'invite@exemple.ci', 'telephone' => '07',
            'created_at' => '2026-12-01 09:00:00', 'updated_at' => '2026-12-01 09:00:00',
        ]);
        DB::table('adhesion_requests')->insert([
            ['uuid' => 'aaaaaaaa-0000-0000-0000-000000000001', 'statut' => 'brouillon', 'raison_sociale' => 'Brouillon SA', 'soumis_at' => null, 'created_at' => now(), 'updated_at' => now()],
            ['uuid' => 'aaaaaaaa-0000-0000-0000-000000000002', 'statut' => 'ticket_emis', 'raison_sociale' => 'Validée SARL', 'soumis_at' => '2026-12-09 11:00:00', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->artisan('demandes:importer-anciennes')->assertSuccessful();
        $this->assertSame(5, Demande::count());
        $this->assertSame(5, Demande::where('source', 'import')->count());

        $creation = Demande::where('origine_table', 'entreprises')->sole();
        $this->assertSame(['creation', 'Vieille SARL', 'Jean Dupont'], [$creation->type, $creation->entreprise, $creation->nom]);
        $this->assertSame('Négoce', $creation->payload['objet_social']);
        $this->assertArrayHasKey('statut', $creation->payload);
        $this->assertSame('soumise', $creation->payload['demandes_entreprises'][0]['statut']);
        $this->assertSame('2025-09-01 10:00:00', $creation->created_at->format('Y-m-d H:i:s'));
        $this->assertStringStartsWith('DEM-2025-', $creation->reference);

        $this->assertSame('Tenue comptable', Demande::where('origine_table', 'client_cga')->sole()->payload['services']);
        $this->assertSame('Validée SARL', Demande::where('origine_table', 'adhesion_requests')->sole()->entreprise);
        $this->assertFalse(Demande::where('entreprise', 'Brouillon SA')->exists());
        $this->assertSame('Marie', Demande::where('type', 'radiation')->sole()->nom);

        // Deuxième passage : rien de nouveau.
        $this->artisan('demandes:importer-anciennes')->assertSuccessful();
        $this->assertSame(5, Demande::count());
        $this->assertSame(2, JournalActivite::where('action', 'demandes.import')->count());

        // Visible dans l'administration avec la mention d'import.
        $this->actingAs($this->admin());
        $this->get(route('admin.demandes.show', $creation))->assertOk()
            ->assertSee('Reprise de l\'ancienne table', false)->assertSee('Vieille SARL');
    }

    public function test_une_soumission_en_direct_n_est_pas_reimportee(): void
    {
        $this->from('/radiation')->post('/radiation', [
            'company_name' => 'ACME', 'siret' => 'CI-1', 'legal_form' => 'sarl', 'reason' => 'Fin', 'date_radiation' => '2026-12-31',
            'contact_name' => 'Awa', 'contact_email' => 'awa@exemple.ci', 'contact_phone' => '0700',
        ])->assertSessionHas('success');
        $this->assertSame(1, Demande::count());

        $this->artisan('demandes:importer-anciennes')->assertSuccessful();
        $this->assertSame(1, Demande::count());
    }
}
