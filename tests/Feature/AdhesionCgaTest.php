<?php

namespace Tests\Feature;

use App\Models\AdhesionRequest;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\FeeSetting;
use App\Models\Ticket;
use App\Services\AdhesionCga;
use App\Support\Tarifs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/**
 * Adhésion en ligne au CGA : lot 1 (présentation, formulaire en 5 étapes,
 * brouillon, contrôles, calcul en direct) et ticket du lot 2 (référence,
 * PDF par e-mail, notification équipe, relances, abandon). Document du
 * 9 décembre 2026.
 */
class AdhesionCgaTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT = 'gerance@acme.ci';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 09:00', 'Africa/Abidjan'));
        config(['dck.notify_recipients' => ['equipe@dc-knowing.test', 'direction@dc-knowing.test']]);
        Storage::fake('local');
        Storage::fake('public');
    }

    // ── Outils ───────────────────────────────────────────────────────────

    /** @return Email[] */
    private function mails(): array
    {
        return array_values(array_map(
            fn ($sent) => $sent->getOriginalMessage(),
            iterator_to_array(app('mailer')->getSymfonyTransport()->messages())
        ));
    }

    private function to(Email $m): array
    {
        return array_map(fn (Address $a) => $a->getAddress(), $m->getTo());
    }

    private function etape1(array $o = []): array
    {
        return array_merge([
            'raison_sociale' => 'ACME CI', 'sigle' => 'ACI', 'forme_juridique' => 'SARL', 'capital' => '1 000 000',
            'rccm' => 'CI-ABJ-2024-B-12345', 'ncc' => '2412345 A', 'siege_commune' => 'Cocody',
            'siege_section' => 'AB', 'siege_parcelle' => '12', 'telephone' => '+225 07 11 22 33 44', 'email' => self::CLIENT,
        ], $o);
    }

    private function etape2(array $o = []): array
    {
        return array_merge([
            'activites' => 'Négoce de matériel informatique', 'code_activite' => '4651', 'date_debut_activite' => '2024-01-15',
            'chiffre_affaires' => '30 000 000', 'regime' => 'reel_simplifie', 'cdi' => 'Cocody', 'exercice_comptable' => '01-12',
        ], $o);
    }

    private function etape3(array $o = []): array
    {
        return array_merge([
            'signataire_nom' => 'Awa Koné', 'signataire_qualite' => 'Gérante', 'signataire_telephone' => '0711223344',
            'signataire_email' => 'awa@acme.ci', 'nb_salaries' => '4', 'cnps_immatricule' => 'oui', 'cnps_numero' => '123456',
        ], $o);
    }

    private function pieces(): array
    {
        return ['pieces' => [
            'rccm' => UploadedFile::fake()->create('rccm.pdf', 200, 'application/pdf'),
            'statuts' => UploadedFile::fake()->create('statuts.pdf', 300, 'application/pdf'),
            'piece_identite' => UploadedFile::fake()->image('cni.jpg', 600, 400),
            'dfe' => UploadedFile::fake()->image('dfe.png', 600, 800),
        ]];
    }

    private function acceptations(): array
    {
        return ['accepte_contrat' => '1', 'accepte_frais' => '1', 'consentement_donnees' => '1'];
    }

    private function etape(int $n, array $data)
    {
        return $this->withHeaders(['Accept' => 'application/json'])->post("/cga/inscription/etape/{$n}", $data);
    }

    /** Parcours complet : 4 étapes enregistrées puis validation finale. Renvoie la réponse finale. */
    private function parcoursComplet(array $e1 = [], array $e2 = [])
    {
        $this->etape(1, $this->etape1($e1))->assertOk();
        $this->etape(2, $this->etape2($e2))->assertOk();
        $this->etape(3, $this->etape3())->assertOk();
        $this->etape(4, $this->pieces())->assertOk();

        return $this->post('/cga/inscription', $this->etape1($e1) + $this->etape2($e2) + $this->etape3() + $this->acceptations());
    }

    // ── Source unique des prix ───────────────────────────────────────────

    public function test_les_prix_du_document_sont_en_base(): void
    {
        $this->assertSame(25000, Tarifs::get('cga.droit_adhesion'));
        $this->assertSame(10000, Tarifs::get('socle.mensuel'));
        $this->assertSame(6, Tarifs::get('socle.mois_avance'));
        $this->assertSame(60000, Tarifs::get('cga.cotisation_forfait'));
        $this->assertSame(6000000, Tarifs::get('cga.cotisation_seuil_ca'));
        $this->assertSame(1, Tarifs::get('cga.cotisation_taux'));
        $this->assertSame(200000000, Tarifs::get('cga.plafond_eligibilite_ca'));
        $this->assertSame(15, Tarifs::get('cga.ticket_validite_jours'));
        $this->assertSame(110000, Tarifs::get('frais.etats_financiers_smt'));
        $this->assertSame(200000, Tarifs::get('frais.etats_financiers_normal'));
        $this->assertSame("Selon le barème de l'Ordre des Experts-Comptables", Tarifs::get('frais.visa_certification'));
        $this->assertSame(50000, Tarifs::get('frais.pv_ago'));
        $this->assertSame(30000, Tarifs::get('frais.pv_ago_formalites'));
        $this->assertSame(1, Tarifs::get('frais.convention_compte_courant_taux'));
        $this->assertSame(50000, Tarifs::get('frais.convention_compte_courant_formalites'));
        $this->assertSame(70000, Tarifs::get('frais.registre_beneficiaires'));
        $this->assertSame(30, Tarifs::get('etablissement.supplement_non_centralise'));
    }

    public function test_le_seeder_est_idempotent_et_garde_les_valeurs_modifiees(): void
    {
        Tarifs::definir('cga.droit_adhesion', 30000);
        $avant = FeeSetting::count();
        (new \Database\Seeders\FeeSettingsSeeder())->run();
        (new \Database\Seeders\FeeSettingsSeeder())->run();

        $this->assertSame($avant, FeeSetting::count());
        $this->assertSame(30000, Tarifs::get('cga.droit_adhesion'));
    }

    public function test_le_cache_des_tarifs_est_vide_a_l_ecriture_et_la_page_suit(): void
    {
        $this->get('/cga')->assertSee('25' . "\u{202F}" . '000');
        Tarifs::definir('cga.droit_adhesion', 27500);

        $this->assertSame(27500, Tarifs::get('cga.droit_adhesion'));
        $this->assertSame(87500, Tarifs::calculCga(30000000)['total_entree']);
        $this->get('/cga')->assertSee('27' . "\u{202F}" . '500')->assertSee('87' . "\u{202F}" . '500');
    }

    public function test_aucun_montant_en_dur_dans_les_vues_et_le_js_de_l_adhesion(): void
    {
        $fichiers = array_merge(glob(resource_path('views/cga/*.blade.php')), [
            public_path('js/cga-adhesion.js'), resource_path('views/pdf/ticket-cga.blade.php'),
            resource_path('views/emails/cga-ticket.blade.php'),
        ]);
        foreach ($fichiers as $f) {
            $code = file_get_contents($f);
            foreach (['25000', '25 000', '10000', '10 000', '60000', '60 000', '85000', '85 000', '6000000', '200000000', '200 000 000', '110 000', '70 000', '120 000'] as $montant) {
                $motif = '/(?<![\d ])' . preg_quote($montant, '/') . '(?![\d])/';
                $this->assertDoesNotMatchRegularExpression($motif, $code, "Montant « {$montant} » écrit en dur dans " . basename($f));
            }
        }
    }

    public function test_api_tarifs_publique_sans_donnees_personnelles(): void
    {
        AdhesionRequest::create(['statut' => 'brouillon', 'raison_sociale' => 'Secrète SARL', 'email' => 'secret@exemple.ci']);

        $r = $this->getJson('/api/tarifs')->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonPath('devise', 'XOF')
            ->assertJsonPath('cga.parametres.droit_adhesion', 25000)
            ->assertJsonPath('cga.parametres.socle_mensuel', 10000)
            ->assertJsonPath('cga.parametres.mois_avance', 6)
            ->assertJsonPath('cga.parametres.plafond_eligibilite_ca', 200000000)
            ->assertJsonStructure(['parametres' => [['cle', 'valeur', 'type', 'libelle', 'groupe', 'unite']], 'frais_hors_honoraires']);

        $this->assertStringContainsString('noindex', $r->headers->get('X-Robots-Tag'));
        $this->assertStringNotContainsString('Secrète', $r->getContent());
        $this->assertStringNotContainsString('@', $r->getContent());
        $this->assertNull($r->headers->get('Set-Cookie'), 'API sans session ni cookie');
    }

    // ── Critères de fin du lot 1 ─────────────────────────────────────────

    public function test_calcul_ca_30_millions(): void
    {
        $c = Tarifs::calculCga(30000000);
        $this->assertTrue($c['eligible']);
        $this->assertSame(25000, $c['droit_adhesion']);
        $this->assertSame(60000, $c['socle_avance']);
        $this->assertSame(85000, $c['total_entree']);
        $this->assertSame(300000, $c['cotisation_annuelle']);
        $this->assertSame(25000, $c['cotisation_mensuelle']);
    }

    public function test_calcul_ca_6_millions_cotisation_forfaitaire(): void
    {
        $this->assertSame(60000, Tarifs::calculCga(6000000)['cotisation_annuelle']);
        $this->assertSame(5000, Tarifs::calculCga(6000000)['cotisation_mensuelle']);
        $this->assertSame(60000, Tarifs::calculCga(1500000)['cotisation_annuelle']);
        $this->assertSame(60001, Tarifs::calculCga(6000100)['cotisation_annuelle']);
    }

    public function test_formulaire_prospect_a_30_millions_voit_85000_et_300000(): void
    {
        $this->etape(1, $this->etape1())->assertOk();
        $this->etape(2, $this->etape2())->assertOk()
            ->assertJsonPath('eligible', true)
            ->assertJsonPath('calcul.total_entree', 85000)
            ->assertJsonPath('calcul.cotisation_annuelle', 300000)
            ->assertJsonPath('calcul.cotisation_mensuelle', 25000);
    }

    public function test_prospect_a_250_millions_est_renvoye_vers_les_offres(): void
    {
        $this->assertFalse(Tarifs::calculCga(250000000)['eligible']);

        $this->etape(1, $this->etape1())->assertOk();
        $this->etape(2, $this->etape2(['chiffre_affaires' => '250 000 000']))->assertOk()
            ->assertJsonPath('eligible', false)
            ->assertJsonPath('message_ineligible', "Votre entreprise relève du cabinet d'expertise");
        $this->assertSame('refuse', AdhesionRequest::first()->statut);

        // La page du formulaire affiche l'arrêt et le lien vers les offres du cabinet.
        $this->get('/cga/inscription')->assertOk()
            ->assertSee("Votre entreprise relève du cabinet d'expertise", false)
            ->assertSee(route('services.offres'), false);

        // La validation finale refuse aussi, sans ticket.
        $this->etape(3, $this->etape3());
        $this->etape(4, $this->pieces());
        $this->post('/cga/inscription', $this->etape1() + $this->etape2(['chiffre_affaires' => '250000000']) + $this->etape3() + $this->acceptations())
            ->assertRedirect('/cga/inscription')->assertSessionHas('error');
        $this->assertSame(0, Ticket::count());
        $this->assertTrue(AuditLog::where('action', 'refus_eligibilite')->exists());
    }

    // ── Page de présentation ─────────────────────────────────────────────

    public function test_page_de_presentation(): void
    {
        $html = $this->get('/cga')->assertOk()
            ->assertSee("S'inscrire au CGA", false)
            ->assertSee(route('cga.inscription'), false)
            ->assertSee('avant le 5 du mois suivant', false)
            ->assertSee('85' . "\u{202F}" . '000')
            ->assertSee('60' . "\u{202F}" . '000')
            ->assertSee("1&nbsp;% du chiffre d'affaires", false)
            ->assertSee('TEE réduite de moitié', false)
            ->assertSee('article 80 du CGI', false)
            ->assertSee('ramené de 6&nbsp;% à 4&nbsp;% du chiffre d', false)
            ->assertSee('au plus tard le 31 janvier', false)
            ->assertSee('dans les 30 jours suivant la déclaration fiscale', false)
            ->assertSee("L'avantage est accordé par l'État, le centre facture le travail.", false)
            ->assertSee("Selon le barème de l'Ordre des Experts-Comptables")
            ->assertSee('data-cga-sim', false)
            ->getContent();

        foreach (['120 000', '120' . "\u{202F}" . '000', '48 h', 'remise', '−10', 'mois offert'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $html, "« {$interdit} » ne doit plus figurer sur /cga");
        }
        $this->assertStringContainsString('<meta name="robots" content="index,follow', $html);
    }

    // ── Validation des champs ────────────────────────────────────────────

    public function test_etape_1_champs_obligatoires_et_montants_en_chiffres(): void
    {
        $this->etape(1, [])->assertStatus(422)->assertJsonValidationErrors([
            'raison_sociale', 'forme_juridique', 'capital', 'rccm', 'ncc', 'siege_commune', 'telephone', 'email',
        ]);
        $this->etape(1, $this->etape1(['capital' => '1 OOO OOO', 'email' => 'pas-un-email', 'forme_juridique' => 'XYZ']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['capital', 'email', 'forme_juridique'])
            ->assertJsonPath('errors.capital.0', 'Le capital social doit être saisi en chiffres uniquement (exemple : 1 000 000).');
        $this->assertSame(0, AdhesionRequest::count());

        // Séparateurs acceptés à la saisie, chiffres seuls en base.
        $this->etape(1, $this->etape1(['capital' => "2\u{202F}500\u{202F}000"]))->assertOk();
        $this->assertSame(2500000, AdhesionRequest::first()->capital);
        $this->assertSame('brouillon', AdhesionRequest::first()->statut);
    }

    public function test_etapes_2_3_et_5_valident_cote_serveur(): void
    {
        $this->etape(1, $this->etape1())->assertOk();
        $this->etape(2, ['regime' => 'synthetique'])->assertStatus(422)->assertJsonValidationErrors([
            'activites', 'date_debut_activite', 'chiffre_affaires', 'regime', 'cdi', 'exercice_comptable',
        ]);
        foreach (['entreprenant', 'reel_simplifie', 'reel_normal', 'ne_sait_pas'] as $regime) {
            $this->etape(2, $this->etape2(['regime' => $regime]))->assertOk();
        }
        $this->etape(3, ['signataire_email' => 'x'])->assertStatus(422)
            ->assertJsonValidationErrors(['signataire_nom', 'signataire_qualite', 'signataire_email']);

        // Validation finale sans acceptations : refusée, saisie conservée.
        $this->etape(3, $this->etape3())->assertOk();
        $this->etape(4, $this->pieces())->assertOk();
        $this->post('/cga/inscription', $this->etape1() + $this->etape2() + $this->etape3())
            ->assertRedirect('/cga/inscription')
            ->assertSessionHasErrors(['accepte_contrat', 'accepte_frais', 'consentement_donnees'])
            ->assertSessionHasInput('raison_sociale', 'ACME CI');
        $this->assertSame(0, Ticket::count());
    }

    public function test_une_etape_suivante_sans_brouillon_est_refusee(): void
    {
        $this->etape(2, $this->etape2())->assertStatus(409)->assertJsonPath('etape', 1);
    }

    // ── Pièces ───────────────────────────────────────────────────────────

    public function test_pieces_type_taille_et_obligation(): void
    {
        $this->etape(1, $this->etape1())->assertOk();

        $this->etape(4, ['pieces' => [
            'rccm' => UploadedFile::fake()->create('rccm.txt', 10, 'text/plain'),
            'dfe' => UploadedFile::fake()->create('dfe.pdf', 6000, 'application/pdf'),
        ]])->assertStatus(422)->assertJsonValidationErrors(['pieces.rccm', 'pieces.dfe']);
        $this->assertSame(0, Document::count());

        // Pièces obligatoires manquantes : statuts exigés d'une SARL.
        $this->etape(4, ['pieces' => ['rccm' => UploadedFile::fake()->create('rccm.pdf', 100, 'application/pdf')]])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pieces.statuts', 'pieces.piece_identite', 'pieces.dfe'])
            ->assertJsonMissingValidationErrors(['pieces.rccm', 'pieces.liasse']);
        $this->assertSame(1, Document::count());
    }

    public function test_entreprise_individuelle_sans_statuts(): void
    {
        $this->etape(1, $this->etape1(['forme_juridique' => 'EI', 'capital' => '0']))->assertOk();
        $p = $this->pieces();
        unset($p['pieces']['statuts']);
        $this->etape(4, $p)->assertOk()->assertJsonPath('obligatoires', ['rccm', 'piece_identite', 'dfe']);
    }

    public function test_pieces_stockees_hors_du_public_et_servies_par_lien_signe(): void
    {
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        $this->etape(1, $this->etape1())->assertOk();
        $this->etape(4, $this->pieces())->assertOk()->assertJsonCount(4, 'documents');

        $doc = Document::where('type', 'rccm')->firstOrFail();
        $this->assertSame('local', $doc->disk);
        Storage::disk('local')->assertExists($doc->chemin);
        $this->assertEmpty(Storage::disk('public')->allFiles(), 'Aucune pièce sur le disque public.');
        $this->assertStringStartsWith('adhesions-cga/', $doc->chemin);
        $this->assertSame(64, strlen($doc->sha256));

        // Lien signé : accessible ; sans signature ou expiré : refusé.
        $this->get($doc->lienSigne(30))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/cga/pieces/' . $doc->id)->assertForbidden();
        $lien = $doc->lienSigne(30);
        $this->travel(31)->minutes();
        $this->get($lien)->assertForbidden();

        // Remplacer une pièce supprime l'ancien fichier.
        $ancien = $doc->chemin;
        $this->etape(4, ['pieces' => ['rccm' => UploadedFile::fake()->create('rccm-v2.pdf', 50, 'application/pdf')]])->assertOk();
        Storage::disk('local')->assertMissing($ancien);
        $this->assertSame(1, Document::where('type', 'rccm')->count());
    }

    // ── Doublon NCC / RCCM ───────────────────────────────────────────────

    public function test_alerte_doublon_ncc_ou_rccm(): void
    {
        AdhesionRequest::create(['statut' => 'ticket_emis', 'raison_sociale' => 'Autre', 'ncc' => '2412345A', 'rccm' => 'CI-ABJ-2020-A-1']);

        $this->etape(1, $this->etape1())->assertOk()->assertJsonPath('doublon', true);
        $this->assertTrue(AdhesionRequest::where('raison_sociale', 'ACME CI')->first()->doublon_signale);
        $this->assertTrue(AuditLog::where('action', 'doublon_signale')->exists());
        $this->get('/cga/inscription')->assertSee('figure déjà dans une demande', false);

        // RCCM identique (espaces et tirets ignorés), NCC différent : toujours signalé.
        $this->post('/cga/inscription/nouvelle');
        $this->etape(1, $this->etape1(['ncc' => '9999999 Z', 'rccm' => 'ci abj 2020 a 1']))->assertOk()->assertJsonPath('doublon', true);

        // Aucun point commun : pas d'alerte.
        $this->post('/cga/inscription/nouvelle');
        $this->etape(1, $this->etape1(['ncc' => '1111111 B', 'rccm' => 'CI-ABJ-2025-B-777']))->assertOk()->assertJsonPath('doublon', false);
    }

    // ── Brouillon et lien de reprise ─────────────────────────────────────

    public function test_brouillon_enregistre_et_lien_de_reprise_par_email(): void
    {
        $this->etape(1, $this->etape1())->assertOk()->assertJsonPath('reprise_envoyee', true);
        $demande = AdhesionRequest::firstOrFail();
        $this->assertSame('brouillon', $demande->statut);
        $this->assertSame(2, $demande->etape);

        $mails = $this->mails();
        $this->assertCount(1, $mails);
        $this->assertSame([self::CLIENT], $this->to($mails[0]));
        $this->assertStringContainsString('lien pour la reprendre', $mails[0]->getSubject());
        preg_match('#href="([^"]*/cga/inscription/reprise/[^"]+)"#', $mails[0]->getHtmlBody(), $m);
        $lien = html_entity_decode($m[1]);
        $this->assertStringContainsString('signature=', $lien);
        $this->assertStringContainsString($demande->uuid, $lien);

        // Le lien n'est envoyé qu'une fois.
        $this->etape(1, $this->etape1(['sigle' => 'NOUVEAU']))->assertOk();
        $this->assertCount(1, $this->mails());
        $this->assertSame('NOUVEAU', $demande->fresh()->sigle);

        // Autre navigateur (session vide) : le lien signé reprend le brouillon.
        $this->flushSession();
        $this->get('/cga/inscription')->assertDontSee('ACME CI');
        $this->get($lien)->assertRedirect('/cga/inscription');
        $this->get('/cga/inscription')->assertOk()->assertSee('Vous reprenez la demande', false)->assertSee('value="ACME CI"', false)
            ->assertSee('data-etape="2"', false);

        // Lien falsifié : refusé.
        $this->get('/cga/inscription/reprise/' . $demande->uuid)->assertForbidden();
        $this->get(str_replace('signature=', 'signature=0', $lien))->assertForbidden();
    }

    // ── Ticket ───────────────────────────────────────────────────────────

    public function test_ticket_emis_avec_reference_montants_pdf_et_notification_equipe(): void
    {
        $r = $this->parcoursComplet();

        $ticket = Ticket::firstOrFail();
        $r->assertRedirect($ticket->lien());
        $this->assertSame('TCK-CGA-2026-0001', $ticket->reference);
        $this->assertSame('emis', $ticket->statut);
        $this->assertSame(25000, (int) $ticket->droit_adhesion);
        $this->assertSame(60000, (int) $ticket->socle_avance);
        $this->assertSame(85000, (int) $ticket->total);
        $this->assertSame(300000, (int) $ticket->cotisation_annuelle);
        $this->assertSame(25000, (int) $ticket->cotisation_mensuelle);
        $this->assertSame('2026-12-25', $ticket->expire_at->timezone('Africa/Abidjan')->format('Y-m-d'));

        $demande = $ticket->adhesion;
        $this->assertSame('ticket_emis', $demande->statut);
        $this->assertNotNull($demande->accepte_contrat_at);
        $this->assertNotNull($demande->accepte_frais_at);
        $this->assertNotNull($demande->consentement_donnees_at);
        $this->assertSame(85000, $demande->montants['total_entree']);
        $this->assertTrue(AuditLog::where('action', 'ticket_emis')->exists());

        // E-mails : lien de reprise, équipe, ticket au client avec PDF.
        $mails = $this->mails();
        $this->assertCount(3, $mails);
        [, $equipe, $client] = $mails;

        $this->assertSame(['equipe@dc-knowing.test', 'direction@dc-knowing.test'], $this->to($equipe));
        $this->assertSame([self::CLIENT], array_map(fn (Address $a) => $a->getAddress(), $equipe->getReplyTo()));
        $this->assertStringContainsString('Nouvelle adhésion CGA : ACME CI (TCK-CGA-2026-0001)', $equipe->getSubject());
        $this->assertStringContainsString('85 000', $equipe->getHtmlBody());
        $this->assertStringContainsString('/cga/pieces/', $equipe->getHtmlBody());

        $this->assertSame([self::CLIENT], $this->to($client));
        $this->assertStringContainsString('TCK-CGA-2026-0001', $client->getSubject());
        $this->assertStringContainsString('85 000', $client->getHtmlBody());
        $pdf = collect($client->getAttachments())->first();
        $this->assertNotNull($pdf, 'Le ticket doit être joint en PDF.');
        $this->assertSame('TCK-CGA-2026-0001.pdf', $pdf->getFilename());
        $this->assertSame('application/pdf', $pdf->getMediaType() . '/' . $pdf->getMediaSubtype());
        $this->assertStringStartsWith('%PDF', $pdf->getBody());

        // Page du ticket : lien signé, jamais indexée, mesure generate_lead à l'émission.
        $this->get($ticket->lien())->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
            ->assertSee('TCK-CGA-2026-0001')
            ->assertSee('85' . "\u{202F}" . '000')
            ->assertSee('25/12/2026')
            ->assertSee('Bientôt disponible', false)
            ->assertSee(config('dck.cga.adresse'))
            ->assertSee("dckTrack('generate_lead', { form_name: 'adhesion_cga', offer_id: 'cga' })", false);
        $this->get($ticket->lien())->assertDontSee("dckTrack('generate_lead'", false);
        $this->get('/cga/ticket/' . $ticket->reference)->assertForbidden();
        $this->get($ticket->lienPdf())->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Une nouvelle visite du formulaire repart d'une demande vierge.
        $this->get('/cga/inscription')->assertDontSee('Vous reprenez la demande', false);
    }

    public function test_references_sequentielles_par_annee_et_uniques(): void
    {
        $service = app(AdhesionCga::class);
        $this->assertSame(1, $service->prochainNumero('ticket_cga', 2026));
        $this->assertSame(2, $service->prochainNumero('ticket_cga', 2026));
        $this->assertSame(1, $service->prochainNumero('ticket_cga', 2027));

        $this->parcoursComplet();
        $this->assertSame('TCK-CGA-2026-0003', Ticket::firstOrFail()->reference);

        $this->post('/cga/inscription/nouvelle');
        $this->parcoursComplet(['ncc' => '777 B', 'rccm' => 'CI-ABJ-2025-B-2']);
        $this->assertSame(['TCK-CGA-2026-0003', 'TCK-CGA-2026-0004'], Ticket::orderBy('id')->pluck('reference')->all());

        // La contrainte d'unicité protège contre un doublon de référence.
        $this->expectException(\Illuminate\Database\QueryException::class);
        Ticket::create(Ticket::first()->only(['adhesion_request_id', 'reference', 'annee', 'numero', 'droit_adhesion', 'socle_mensuel', 'mois_avance', 'socle_avance', 'total', 'cotisation_annuelle', 'cotisation_mensuelle']) + ['emis_at' => now(), 'expire_at' => now()]);
    }

    public function test_le_ticket_reprend_les_prix_du_moment(): void
    {
        Tarifs::definir('socle.mois_avance', 3);
        $this->parcoursComplet(e2: ['chiffre_affaires' => '6 000 000']);
        $t = Ticket::firstOrFail();
        $this->assertSame(55000, (int) $t->total);
        $this->assertSame(60000, (int) $t->cotisation_annuelle);
        $this->assertSame(3, (int) $t->mois_avance);
    }

    // ── Relances et abandon ──────────────────────────────────────────────

    public function test_relances_j3_j7_puis_abandon_a_la_date_limite(): void
    {
        $this->parcoursComplet();
        $ticket = Ticket::firstOrFail();
        $base = count($this->mails());

        $this->travelTo(Carbon::parse('2026-12-12 08:17', 'Africa/Abidjan'));
        $this->artisan('cga:relancer-tickets')->assertSuccessful();
        $this->assertCount($base, $this->mails(), 'Rien avant J+3.');

        $this->travelTo(Carbon::parse('2026-12-13 08:17', 'Africa/Abidjan'));
        $this->artisan('cga:relancer-tickets')->assertSuccessful();
        $this->artisan('cga:relancer-tickets')->assertSuccessful();
        $mails = $this->mails();
        $this->assertCount($base + 1, $mails, 'Une seule relance à J+3.');
        $this->assertStringContainsString('Rappel', end($mails)->getSubject());
        $this->assertStringStartsWith('%PDF', collect(end($mails)->getAttachments())->first()->getBody());
        $this->assertNotNull($ticket->fresh()->relance_1_at);

        $this->travelTo(Carbon::parse('2026-12-17 08:17', 'Africa/Abidjan'));
        $this->artisan('cga:relancer-tickets')->assertSuccessful();
        $this->artisan('cga:relancer-tickets')->assertSuccessful();
        $this->assertCount($base + 2, $this->mails(), 'Une seule relance à J+7.');
        $this->assertNotNull($ticket->fresh()->relance_2_at);

        // Dernier jour de validité : toujours en attente.
        $this->travelTo(Carbon::parse('2026-12-25 20:00', 'Africa/Abidjan'));
        $this->artisan('cga:relancer-tickets')->assertSuccessful();
        $this->assertSame('emis', $ticket->fresh()->statut);

        // Lendemain de la date limite : abandonné.
        $this->travelTo(Carbon::parse('2026-12-26 08:17', 'Africa/Abidjan'));
        $this->artisan('cga:relancer-tickets')->assertSuccessful();
        $this->assertSame('abandonne', $ticket->fresh()->statut);
        $this->assertSame('abandonne', $ticket->adhesion->fresh()->statut);
        $this->assertCount($base + 2, $this->mails());
        $this->assertTrue(AuditLog::where('action', 'abandon_ticket_expire')->exists());
    }

    public function test_la_commande_est_planifiee(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());
        $this->assertTrue($events->contains(fn ($e) => str_contains($e->command ?? '', 'cga:relancer-tickets')));
    }

    // ── SEO ──────────────────────────────────────────────────────────────

    public function test_formulaire_et_ticket_jamais_indexes_ni_listes(): void
    {
        $this->get('/cga/inscription')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
            ->assertSee('<title>Inscription au CGA en ligne | DC-KNOWING</title>', false);

        foreach (['/sitemap-pages.xml', '/llms.txt'] as $url) {
            $contenu = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('/cga', $contenu);
            $this->assertStringNotContainsString('/cga/inscription', $contenu, $url);
            $this->assertStringNotContainsString('/cga/ticket', $contenu, $url);
        }
    }

    public function test_formulaire_accessible_cinq_etapes_et_regimes_en_vigueur(): void
    {
        $html = $this->get('/cga/inscription')->assertOk()->getContent();
        $this->assertSame(5, substr_count($html, 'class="cga-step"'));
        foreach (['Entreprenant', 'Réel simplifié', 'Réel normal', 'Je ne sais pas'] as $regime) {
            $this->assertStringContainsString($regime, $html);
        }
        foreach (['Impôt synthétique', 'Micro-entreprise'] as $ancien) {
            $this->assertStringNotContainsString($ancien, $html);
        }
        // Chaque champ visible a son libellé.
        preg_match_all('#<(?:input|select|textarea)\b[^>]*\bid="([^"]+)"#', $html, $ids);
        foreach ($ids[1] as $id) {
            $this->assertStringContainsString('for="' . $id . '"', $html, "Champ sans libellé : {$id}");
        }
        $this->assertStringContainsString('accept=".pdf,.jpg,.jpeg,.png', $html);
        $this->assertStringContainsString('inputmode="numeric"', $html);
    }
}
