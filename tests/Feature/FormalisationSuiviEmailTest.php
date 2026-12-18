<?php

namespace Tests\Feature;

use App\Contracts\BoiteReception;
use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Models\DossierMessage;
use App\Models\EmailNonRattache;
use App\Services\CreationDossiers;
use App\Support\ContenuFormalisation;
use App\Support\EmailEntrant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/**
 * Suivi par e-mail des demandes de formalisation (docs/creation/automatisation-formalisation.md) :
 * dossier silencieux, confirmation à +5 minutes, réponses du prospect (webhook et IMAP).
 */
class FormalisationSuiviEmailTest extends TestCase
{
    use RefreshDatabase;

    private const PROSPECT = 'awa@exemple.ci';

    private const SECRET = 'secret-de-test-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config([
            'dck.notify_recipients' => ['equipe@dc-knowing.test'],
            'mail.from.address' => 'infos@dc-knowing.com',
            'creation.confirmation.reply_to' => 'formalisation@dc-knowing.com',
            'creation.reception.webhook_secret' => self::SECRET,
            'creation.conseiller_defaut' => '',
        ]);
        $this->travelTo(Carbon::parse('2026-12-18 10:00:00', 'Africa/Abidjan'));
    }

    // ── Outils ───────────────────────────────────────────────────────

    /** @return Email[] */
    private function envoyes(): array
    {
        return array_values(array_map(fn ($s) => $s->getOriginalMessage(), iterator_to_array(app('mailer')->getSymfonyTransport()->messages())));
    }

    private function viderEnvois(): void
    {
        app('mailer')->getSymfonyTransport()->flush();
    }

    private function adresses(array $liste): array
    {
        return array_map(fn (Address $a) => $a->getAddress(), $liste);
    }

    private function formulaire(array $plus = []): array
    {
        return array_merge([
            'formejuridique' => 'sarl', 'denomination' => 'AWA COIFFURE SARL', 'capital' => '1000000', 'nombre_associes' => '2',
            'objet_social' => 'Coiffure et vente de produits', 'nom' => 'Awa Koné', 'siege_social' => 'Cocody Angré', 'ville' => 'Abidjan',
            'duree' => '99', 'email' => self::PROSPECT, 'telephone' => '0700000000',
        ], $plus);
    }

    private function deposer(array $plus = []): DossierCreation
    {
        $this->from('/creation')->post('/creation', $this->formulaire($plus))->assertRedirect('/creation')->assertSessionHas('success');

        return DossierCreation::latest('id')->firstOrFail();
    }

    private function confirmer(DossierCreation $d): DossierCreation
    {
        $this->travel(5)->minutes();
        $this->artisan('creation:envoyer-confirmations')->assertSuccessful();

        return $d->fresh();
    }

    private function webhook(array $donnees, array $entetes = ['X-Webhook-Secret' => self::SECRET])
    {
        return $this->withHeaders($entetes)->postJson('/webhooks/email-entrant', $donnees);
    }

    private function pdf(): string
    {
        return base64_encode("%PDF-1.4\n% piece de test\n");
    }

    // ── Soumission ───────────────────────────────────────────────────

    public function test_demande_creation_ouvre_un_dossier_sans_accuse_immediat(): void
    {
        $d = $this->deposer();

        $this->assertMatchesRegularExpression('/^CRE-2026-\d{5}$/', $d->reference);
        $this->assertSame(['formalisation', 'formulaire', 'sarl', 'nouvelle'], [$d->prestation, $d->source, $d->forme, $d->statut]);
        $this->assertSame(self::PROSPECT, $d->client_email);
        $this->assertTrue($d->confirmation_prevue_le->equalTo(now()->addMinutes(5)));
        $this->assertNotNull($d->demande_id);

        // Seule la notification habituelle du cabinet part ; le prospect n'a encore rien reçu.
        $envoyes = $this->envoyes();
        $this->assertCount(1, $envoyes);
        $this->assertSame(['equipe@dc-knowing.test'], $this->adresses($envoyes[0]->getTo()));
        $this->assertStringContainsString('Nouvelle demande de création : AWA COIFFURE SARL', $envoyes[0]->getSubject());
    }

    public function test_devis_formalisation_ouvre_un_dossier_avec_la_meme_reponse_qu_avant(): void
    {
        $this->postJson('/quote/submit', [
            'client' => 'Awa Koné', 'email' => self::PROSPECT, 'tel' => '0700000000', 'entreprise' => 'Awa Coiffure', 'forme' => 'SARL',
            'offre' => 'Assistance à la Formalisation', 'offre_id' => 'presta-formalisation', 'montant' => 150000, 'id' => 'DEV-1797220851195',
        ])->assertOk()->assertExactJson(['success' => true, 'message' => 'Votre demande de devis a été envoyée avec succès.']);

        $d = DossierCreation::sole();
        $this->assertSame(['devis', 'sarl', 'DEV-1797220851195', 'Awa Coiffure'], [$d->source, $d->forme, $d->devis_reference, $d->denomination]);
        $this->assertCount(1, $this->envoyes(), 'Notification du cabinet seulement, sans accusé générique au prospect.');

        // Libellé seul (ancienne page en cache) : reconnu aussi.
        $this->postJson('/quote/submit', ['client' => 'Yao', 'email' => 'yao@exemple.ci', 'offre' => "Création d'entreprise clé en main"])->assertOk();
        $this->assertSame(2, DossierCreation::count());
    }

    public function test_autres_prestations_non_concernees(): void
    {
        $this->postJson('/quote/submit', ['client' => 'Awa Koné', 'email' => self::PROSPECT, 'offre' => 'Formule Croissance', 'montant' => 250000])->assertOk();
        $this->from('/modification')->post('/modification', [
            'type_modification' => 'siege', 'forme_juridique' => 'sarl', 'denomination' => 'ACME', 'capital' => '1000000',
            'nb_associes' => '2', 'objet' => 'Transfert du siège', 'ville' => 'Abidjan', 'siege' => 'Cocody',
            'nom' => 'Awa Koné', 'email' => self::PROSPECT, 'telephone' => '0700000000',
        ]);

        $this->assertSame(0, DossierCreation::count());
        $accuses = array_filter($this->envoyes(), fn (Email $m) => $this->adresses($m->getTo()) === [self::PROSPECT]);
        $this->assertCount(2, $accuses, 'Les autres prestations gardent leur accusé de réception immédiat.');
    }

    public function test_suivi_desactive_rend_l_accuse_habituel(): void
    {
        config(['creation.prestations.formalisation.actif' => false]);
        $this->from('/creation')->post('/creation', $this->formulaire())->assertRedirect('/creation');

        $this->assertSame(0, DossierCreation::count());
        $this->assertCount(2, $this->envoyes());
    }

    public function test_echec_d_ouverture_du_dossier_la_demande_aboutit_avec_l_accuse_habituel(): void
    {
        Schema::drop('dossier_evenements');
        $this->from('/creation')->post('/creation', $this->formulaire())->assertRedirect('/creation')->assertSessionHas('success');

        $this->assertSame(0, DossierCreation::count());
        $envoyes = $this->envoyes();
        $this->assertCount(2, $envoyes);
        $this->assertSame([self::PROSPECT], $this->adresses($envoyes[1]->getTo()));
        $this->assertDatabaseHas('journal_activites', ['action' => 'creation.dossier', 'resultat' => 'erreur']);
    }

    // ── E-mail de confirmation à +5 minutes ──────────────────────────

    public function test_confirmation_envoyee_apres_cinq_minutes_une_seule_fois(): void
    {
        $d = $this->deposer();
        $this->viderEnvois();

        $this->travel(4)->minutes();
        $this->artisan('creation:envoyer-confirmations')->assertSuccessful();
        $this->assertCount(0, $this->envoyes(), 'Rien avant 5 minutes.');

        $d = $this->confirmer($d);
        $envoyes = $this->envoyes();
        $this->assertCount(1, $envoyes);
        $mail = $envoyes[0];
        $this->assertSame([self::PROSPECT], $this->adresses($mail->getTo()));
        $this->assertSame('Nous avons bien reçu votre demande de formalisation – DC-KNOWING ['.$d->reference.']', $mail->getSubject());
        $this->assertSame(['formalisation@dc-knowing.com'], $this->adresses($mail->getReplyTo()));
        $this->assertStringContainsString('formalisation@dc-knowing.com', $mail->getHtmlBody());
        $this->assertStringContainsString('Répondez directement à cet e-mail', $mail->getTextBody());

        // Message-ID enregistré pour rattacher les réponses ; dossier en attente de réponse.
        $envoi = DossierMessage::sole();
        $this->assertSame(['sortant', 'confirmation'], [$envoi->sens, $envoi->type]);
        $this->assertSame($envoi->message_id, $mail->getHeaders()->get('Message-ID')->getId());
        $this->assertSame('attente_reponse', $d->statut);
        $this->assertNotNull($d->confirmation_envoyee_le);
        $this->assertSame(['nouvelle', 'confirmation_envoyee', 'attente_reponse'], $d->evenements()->reorder('id')->whereNotNull('statut_apres')->pluck('statut_apres')->all());

        // Commande relancée (ou lancée deux fois) : aucun second envoi.
        $this->travel(1)->minutes();
        $this->artisan('creation:envoyer-confirmations');
        $this->artisan('creation:envoyer-confirmations');
        $this->assertCount(1, $this->envoyes());
    }

    public function test_verrou_atomique_empeche_le_double_envoi(): void
    {
        $d = $this->deposer();
        $this->viderEnvois();
        $this->travel(5)->minutes();

        // Un autre processus a pris le verrou : rien n'est envoyé.
        $d->forceFill(['confirmation_verrou' => 'autre-processus', 'confirmation_verrou_le' => now()])->save();
        $this->assertNull(app(CreationDossiers::class)->envoyerConfirmation($d->id));
        $this->assertSame(['envoyes' => 0, 'echecs' => 0], app(CreationDossiers::class)->envoyerConfirmationsDues());

        // Verrou abandonné (processus interrompu) : repris après 10 minutes, un seul envoi.
        $this->travel(11)->minutes();
        $this->assertTrue(app(CreationDossiers::class)->envoyerConfirmation($d->id));
        $this->assertNull(app(CreationDossiers::class)->envoyerConfirmation($d->id));
        $this->assertCount(1, $this->envoyes());
    }

    public function test_echecs_d_envoi_limites_puis_alerte_au_cabinet(): void
    {
        ProspectInjoignableTransport::$envoyes = [];
        app('mail.manager')->extend('panne_prospect', fn () => new ProspectInjoignableTransport(self::PROSPECT));
        config(['mail.mailers.panne_prospect' => ['transport' => 'panne_prospect'], 'mail.default' => 'panne_prospect']);
        app('mail.manager')->purge();

        $d = $this->deposer();
        for ($i = 1; $i <= 6; $i++) {
            $this->travel(5 * $i)->minutes();
            $this->artisan('creation:envoyer-confirmations')->assertSuccessful();
        }
        $d->refresh();

        $this->assertNull($d->confirmation_envoyee_le);
        $this->assertSame(5, $d->confirmation_tentatives, 'Tentatives limitées à 5.');
        $this->assertTrue($d->confirmationEnEchec());
        $this->assertStringContainsString('TransportException', $d->confirmation_erreur);
        $this->assertSame('nouvelle', $d->statut);
        $alertes = array_filter(ProspectInjoignableTransport::$envoyes, fn (Email $m) => str_contains($m->getSubject(), "Échec d'envoi de la confirmation"));
        $this->assertCount(1, $alertes, 'Le cabinet est prévenu une seule fois.');
    }

    // ── Contenu de l'e-mail ──────────────────────────────────────────

    private function rendu(DossierCreation $d): string
    {
        return (new DossierCreationMail($d->fresh()))->render();
    }

    public function test_questions_deja_repondues_non_reposees_pour_une_sarl(): void
    {
        $html = html_entity_decode($this->rendu($this->deposer()), ENT_QUOTES);

        $this->assertStringContainsString('AWA COIFFURE SARL', $html);
        $this->assertStringContainsString('1 000 000 FCFA', $html);
        $this->assertStringNotContainsString('unipersonnelle', $html);
        $this->assertStringNotContainsString("Combien d'associés", $html);
        $this->assertStringNotContainsString('Quel capital social', $html);
        $this->assertStringNotContainsString('dénomination sociale envisagez', $html);
        $this->assertStringNotContainsString('adresse du siège social', $html);
        $this->assertStringContainsString('répartir les parts sociales', $html);
        $this->assertStringContainsString("chiffre d'affaires annuel", $html);
        $this->assertStringContainsString("chiffre d'affaires mensuel", $html);
        $this->assertStringContainsString("d'autres précisions", $html);
    }

    public function test_sasu_ni_configuration_ni_repartition_demandees(): void
    {
        $html = html_entity_decode($this->rendu($this->deposer(['formejuridique' => 'sasu', 'nombre_associes' => '1', 'denomination' => 'KONE TECH SASU'])), ENT_QUOTES);

        $this->assertStringNotContainsString('unipersonnelle', $html);
        $this->assertStringNotContainsString("Combien d'associés", $html);
        $this->assertStringNotContainsString('répartir', $html);
        $this->assertStringNotContainsString('Configuration de la société', $html);
        $this->assertStringContainsString('A. Informations financières', $html);
        $this->assertStringContainsString('(DNSV)', $html);
    }

    public function test_devis_sans_details_toutes_les_questions_sont_posees(): void
    {
        $this->postJson('/quote/submit', ['client' => 'Yao', 'email' => 'yao@exemple.ci', 'offre_id' => 'presta-formalisation', 'offre' => 'Assistance à la Formalisation'])->assertOk();
        $html = html_entity_decode($this->rendu(DossierCreation::sole()), ENT_QUOTES);

        foreach (['unipersonnelle', "Combien d'associés", 'Quel capital social', 'dénomination sociale envisagez', "l'adresse du siège social", 'La liste sera précisée'] as $attendu) {
            $this->assertStringContainsString($attendu, $html);
        }
    }

    public function test_aucun_prix_ni_devis_dans_l_email(): void
    {
        $this->postJson('/quote/submit', [
            'client' => 'Awa Koné', 'email' => self::PROSPECT, 'forme' => 'SAS', 'offre_id' => 'presta-formalisation',
            'offre' => 'Assistance à la Formalisation', 'montant' => 150000, 'unite' => 'HT', 'id' => 'DEV-42',
        ])->assertOk();
        $d = DossierCreation::sole();
        $mail = new DossierCreationMail($d);
        $html = html_entity_decode($mail->render(), ENT_QUOTES);
        $texte = view('emails.creation.client-texte', $mail->content()->with)->render();

        foreach ([$html, $texte] as $contenu) {
            $this->assertStringNotContainsString('150', $contenu);
            $this->assertDoesNotMatchRegularExpression('/\b(prix|tarifs?|honoraires|devis|frais|montant|F ?CFA HT|acompte|paiement)\b/iu', $contenu);
        }
    }

    public function test_documents_differents_selon_la_forme(): void
    {
        $libelles = fn (string $forme) => array_column(ContenuFormalisation::pour(new DossierCreation(['forme' => $forme, 'formulaire' => []]))->pieces(), 'libelle');
        $sarl = $libelles('sarl');
        $sas = $libelles('sas');
        $ei = $libelles('ei');

        $this->assertNotEquals($sarl, $sas);
        $this->assertNotEquals($sarl, $ei);
        $this->assertContains('Certificat de résidence de moins de 6 mois', $ei);
        $this->assertNotContains('Certificat de résidence de moins de 6 mois', $sarl);
        $this->assertNotEmpty(preg_grep('/DNSV/', $sas));
        $this->assertEmpty(preg_grep('/DNSV/', $sarl));
        // Les actes préparés par le cabinet ne sont jamais demandés au prospect.
        $this->assertEmpty(preg_grep('/^Statuts :|Formulaire unique/', array_merge($sarl, $sas, $ei)));
        $this->assertContains("Copie de la CNI ou du passeport du dirigeant et de chaque associé", $sarl);
    }

    // ── Réponses par webhook ─────────────────────────────────────────

    public function test_webhook_protege_par_secret(): void
    {
        $donnees = ['from' => self::PROSPECT, 'subject' => 'Test', 'text' => 'Bonjour'];
        $this->webhook($donnees, [])->assertStatus(401);
        $this->webhook($donnees, ['X-Webhook-Secret' => 'mauvais'])->assertStatus(401);
        $this->webhook(['subject' => 'Sans expéditeur'])->assertStatus(422);
        $this->postJson('/webhooks/email-entrant?secret='.self::SECRET, $donnees)->assertOk()->assertJson(['statut' => 'ignore', 'raison' => 'hors_sujet']);

        config(['creation.reception.webhook_secret' => '']);
        $this->webhook($donnees)->assertNotFound();
    }

    public function test_reponse_rattachee_par_in_reply_to_avec_pieces_jointes(): void
    {
        $d = $this->confirmer($this->deposer());
        $idConfirmation = DossierMessage::sole()->message_id;
        $this->viderEnvois();

        $this->webhook([
            'from' => 'Awa Koné <'.self::PROSPECT.'>', 'to' => 'formalisation@dc-knowing.com',
            'subject' => 'Re: Nous avons bien reçu votre demande',
            'text' => "Bonjour,\nVoici mes documents. Capital libéré à 100 %.\n\nLe jeu. 18 déc. 2026 à 10:05, DC-KNOWING <infos@dc-knowing.com> a écrit :\n> Bonjour Awa Koné,\n> Documents à fournir",
            'message_id' => '<rep-1@mail.exemple.ci>', 'in_reply_to' => '<'.$idConfirmation.'>', 'references' => '<'.$idConfirmation.'>',
            'attachments' => [
                ['filename' => 'CNI Awa.pdf', 'content_type' => 'application/pdf', 'content' => $this->pdf()],
                ['filename' => 'virus.exe', 'content_type' => 'application/octet-stream', 'content' => base64_encode('MZ')],
            ],
        ])->assertOk()->assertJson(['statut' => 'rattache', 'reference' => $d->reference]);

        $d->refresh();
        $this->assertSame('documents_recus', $d->statut);
        $rep = DossierMessage::where('sens', 'entrant')->sole();
        $this->assertSame("Bonjour,\nVoici mes documents. Capital libéré à 100 %.", $rep->texte);
        $this->assertStringContainsString('a écrit', $rep->texte_complet);
        $this->assertCount(1, $rep->pieces_jointes);
        $this->assertSame('CNI Awa.pdf', $rep->pieces_jointes[0]['nom']);
        Storage::disk('local')->assertExists($rep->pieces_jointes[0]['chemin']);
        $this->assertStringStartsWith('dossiers-creation/'.$d->reference.'/reponses/', $rep->pieces_jointes[0]['chemin']);
        $this->assertSame([['nom' => 'virus.exe', 'raison' => 'type non accepté']], $rep->pieces_ignorees);
        $this->assertNull($rep->lu_le);

        // Le cabinet (équipe, faute de conseiller) est prévenu.
        $notif = $this->envoyes();
        $this->assertCount(1, $notif);
        $this->assertSame(['equipe@dc-knowing.test'], $this->adresses($notif[0]->getTo()));
        $this->assertStringContainsString('Réponse du prospect : '.$d->reference, $notif[0]->getSubject());
        $this->assertStringContainsString('virus.exe', $notif[0]->getHtmlBody());
    }

    public function test_rattachement_par_reference_dans_l_objet_sans_piece_jointe(): void
    {
        $d = $this->confirmer($this->deposer());
        $this->webhook([
            'from' => 'autre.adresse@gmail.com', 'subject' => 'Ma demande ['.$d->reference.']',
            'html' => '<p>Bonjour,</p><p>Le chiffre d&#039;affaires prévu est de <b>30 millions</b>.</p><style>p{}</style>',
            'message_id' => 'html-1@gmail.com',
        ])->assertOk()->assertJson(['statut' => 'rattache']);

        $this->assertSame('reponse_recue', $d->fresh()->statut);
        $rep = DossierMessage::where('sens', 'entrant')->sole();
        $this->assertSame("Bonjour,\n\nLe chiffre d'affaires prévu est de 30 millions.", $rep->texte);
    }

    public function test_rattachement_par_expediteur_seulement_si_un_seul_dossier_ouvert(): void
    {
        $d = $this->confirmer($this->deposer());
        $this->webhook(['from' => strtoupper(self::PROSPECT), 'subject' => 'Mes réponses', 'text' => 'Capital : 2 millions', 'message_id' => 'exp-1@x'])
            ->assertJson(['statut' => 'rattache', 'reference' => $d->reference]);

        $this->deposer(['denomination' => 'SECOND PROJET']);
        $this->webhook(['from' => self::PROSPECT, 'subject' => 'Encore moi', 'text' => 'Bonjour', 'message_id' => 'exp-2@x'])
            ->assertJson(['statut' => 'non_rattache', 'raison' => 'plusieurs_dossiers']);
    }

    public function test_email_non_rattache_conserve_et_cabinet_prevenu(): void
    {
        $this->webhook([
            'from' => 'inconnu@exemple.ci', 'subject' => 'Question', 'text' => 'Bonjour, je voudrais des informations sur la formalisation de mon entreprise.',
            'message_id' => 'inconnu-1@exemple.ci',
            'attachments' => [['filename' => 'plan.png', 'content_type' => 'image/png', 'content' => base64_encode(str_repeat('x', 20000))]],
        ])->assertOk()->assertJson(['statut' => 'non_rattache', 'raison' => 'inconnu']);

        $e = EmailNonRattache::sole();
        $this->assertSame(['inconnu@exemple.ci', 'webhook', 'inconnu'], [$e->de, $e->canal, $e->motif]);
        Storage::disk('local')->assertExists($e->pieces_jointes[0]['chemin']);
        $this->assertNull($e->traite_le);
        $notif = $this->envoyes()[0];
        $this->assertSame(['equipe@dc-knowing.test'], $this->adresses($notif->getTo()));
        $this->assertStringContainsString('E-mail non rattaché', $notif->getSubject());
    }

    public function test_deux_reponses_au_meme_dossier_et_doublon_ignore(): void
    {
        $d = $this->confirmer($this->deposer());
        $ref = '['.$d->reference.']';
        $premier = ['from' => self::PROSPECT, 'subject' => 'Re: '.$ref, 'text' => 'Première partie', 'message_id' => '<p1@x>',
            'attachments' => [['filename' => 'bail.pdf', 'content' => $this->pdf()]]];
        $this->webhook($premier)->assertJson(['statut' => 'rattache']);
        $this->webhook($premier)->assertJson(['statut' => 'doublon']);
        // Seconde réponse, sans pièce jointe, dans le fil de la première : même dossier, statut gardé.
        $this->webhook(['from' => self::PROSPECT, 'subject' => 'Re: '.$ref, 'text' => 'Seconde partie', 'message_id' => '<p2@x>', 'in_reply_to' => '<p1@x>'])
            ->assertJson(['statut' => 'rattache', 'reference' => $d->reference]);

        $this->assertSame(2, $d->messages()->where('sens', 'entrant')->count());
        $this->assertSame('documents_recus', $d->fresh()->statut);
    }

    public function test_reponses_automatiques_et_boucles_ignorees(): void
    {
        $d = $this->confirmer($this->deposer());
        $ref = ' ['.$d->reference.']';
        $this->webhook(['from' => self::PROSPECT, 'subject' => 'Réponse automatique : absent'.$ref, 'text' => 'Je suis absente', 'message_id' => 'a1@x'])
            ->assertJson(['statut' => 'ignore', 'raison' => 'reponse_automatique']);
        $this->webhook(['from' => self::PROSPECT, 'subject' => 'Re:'.$ref, 'text' => 'Merci', 'message_id' => 'a2@x', 'headers' => ['Auto-Submitted' => 'auto-replied']])
            ->assertJson(['statut' => 'ignore']);
        $this->webhook(['from' => 'DC-KNOWING <infos@dc-knowing.com>', 'subject' => 'Copie'.$ref, 'text' => 'x', 'message_id' => 'a3@x'])
            ->assertJson(['statut' => 'ignore', 'raison' => 'boucle']);
        $this->webhook(['from' => 'MAILER-DAEMON@mail.exemple.ci', 'subject' => 'Undelivered Mail Returned to Sender', 'text' => 'Adresse inconnue'.$ref, 'message_id' => 'a4@x'])
            ->assertJson(['statut' => 'non_rattache', 'raison' => 'non_remise']);

        $this->assertSame(0, DossierMessage::where('sens', 'entrant')->count());
        $this->assertSame('attente_reponse', $d->fresh()->statut);
    }

    public function test_pieces_jointes_en_multipart(): void
    {
        $d = $this->confirmer($this->deposer());
        $this->withHeaders(['X-Webhook-Secret' => self::SECRET])->post('/webhooks/email-entrant', [
            'from' => self::PROSPECT, 'subject' => 'Documents ['.$d->reference.']', 'text' => 'Ci-joint', 'message_id' => 'mp-1@x',
            'attachments' => [UploadedFile::fake()->createWithContent('plan.pdf', "%PDF-1.4\n"), UploadedFile::fake()->createWithContent('photo.jpg', str_repeat('j', 2048))],
        ])->assertOk()->assertJson(['statut' => 'rattache']);

        $rep = DossierMessage::where('sens', 'entrant')->sole();
        $this->assertSame(['plan.pdf', 'photo.jpg'], array_column($rep->pieces_jointes, 'nom'));
    }

    public function test_piece_jointe_trop_volumineuse_signalee(): void
    {
        config(['creation.pieces_jointes.taille_max_ko' => 1]);
        $d = $this->confirmer($this->deposer());
        $this->webhook(['from' => self::PROSPECT, 'subject' => '['.$d->reference.']', 'text' => 'x', 'message_id' => 'big@x',
            'attachments' => [['filename' => 'gros.pdf', 'content' => base64_encode(str_repeat('a', 4096))]]])->assertOk();

        $rep = DossierMessage::where('sens', 'entrant')->sole();
        $this->assertNull($rep->pieces_jointes);
        $this->assertSame([['nom' => 'gros.pdf', 'raison' => 'trop volumineux']], $rep->pieces_ignorees);
        $this->assertSame('reponse_recue', $d->fresh()->statut);
    }

    // ── Relève IMAP ──────────────────────────────────────────────────

    public function test_releve_imap_avec_une_boite_simulee(): void
    {
        $d = $this->confirmer($this->deposer());
        $id = DossierMessage::sole()->message_id;
        $boite = new BoiteSimulee([
            [EmailEntrant::depuisTableau(['from' => self::PROSPECT, 'subject' => 'RE: votre demande', 'text' => 'Mes pièces', 'message_id' => '<imap-1@x>', 'in_reply_to' => "<{$id}>",
                'attachments' => [['filename' => 'casier.pdf', 'content' => $this->pdf()]]]), 'm1'],
            [null, 'm2'], // illisible : laissé dans la boîte
            // Courrier ordinaire de la boîte partagée (infos@) : ni enregistré, ni rangé.
            [EmailEntrant::depuisTableau(['from' => 'fournisseur@exemple.ci', 'subject' => 'Facture de décembre', 'text' => 'Bonjour, ci-joint notre facture.', 'message_id' => '<facture@x>']), 'm3'],
        ]);
        $this->app->instance(BoiteReception::class, $boite);

        config(['creation.reception.imap.host' => 'mail.exemple.test', 'creation.reception.imap.username' => 'infos@exemple.test', 'creation.reception.imap.password' => '']);
        $this->artisan('creation:relever-reponses')->expectsOutputToContain('DCK_INBOUND_IMAP_PASSWORD')->assertSuccessful();
        $this->assertSame([], $boite->avances);

        config(['creation.reception.imap.password' => 'secret']);
        $this->artisan('creation:relever-reponses')->assertSuccessful();

        $this->assertSame(['m1'], $boite->ranges);
        $this->assertSame(['m1', 'm2', 'm3'], $boite->avances);
        $rep = DossierMessage::where('sens', 'entrant')->sole();
        $this->assertSame(['imap', $d->id], [$rep->canal, $rep->dossier_id]);
        $this->assertSame('documents_recus', $d->fresh()->statut);
        $this->assertSame(0, EmailNonRattache::count(), 'Le courrier ordinaire de la boîte partagée reste à l\'équipe.');
        $this->assertDatabaseHas('journal_activites', ['action' => 'creation.releve', 'resultat' => 'erreur']);

        // Le même message revu (boîte recréée…) : doublon, rangé sans nouveau rattachement.
        $boite->messages = [[EmailEntrant::depuisTableau(['from' => self::PROSPECT, 'subject' => 'RE', 'text' => 'Mes pièces', 'message_id' => '<imap-1@x>']), 'm1bis']];
        $this->artisan('creation:relever-reponses')->assertSuccessful();
        $this->assertSame(1, DossierMessage::where('sens', 'entrant')->count());
        $this->assertSame(['m1', 'm1bis'], $boite->ranges);
    }

    public function test_releve_imap_erreur_passagere_reessayee_puis_abandonnee(): void
    {
        $this->deposer();
        config(['creation.reception.imap' => ['host' => 'h', 'username' => 'u', 'password' => 'p'] + config('creation.reception.imap')]);
        $message = EmailEntrant::depuisTableau(['from' => self::PROSPECT, 'subject' => 'x', 'text' => 'x', 'message_id' => '<e@x>']);
        $boite = new BoiteSimulee([[$message, 'm1'], [$message, 'm2']]);
        $boite->echecsMax = 2;
        $this->app->instance(BoiteReception::class, $boite);
        $this->mock(\App\Services\ReponsesEntrantes::class)->shouldReceive('traiter')->andThrow(new \RuntimeException('base indisponible'));

        $this->artisan('creation:relever-reponses')->assertSuccessful();
        $this->assertSame([], $boite->avances, 'Erreur passagère : arrêt, nouvel essai à la relève suivante.');
        $this->artisan('creation:relever-reponses')->assertSuccessful();
        $this->assertSame(['m1'], array_slice($boite->avances, 0, 1), 'Abandonné après plusieurs échecs.');
    }

    public function test_boite_partagee_courrier_ordinaire_ignore_mais_demande_liee_conservee(): void
    {
        $this->webhook(['from' => 'banque@exemple.ci', 'subject' => 'Relevé', 'text' => 'Votre relevé', 'message_id' => 'b1@x'])
            ->assertJson(['statut' => 'ignore', 'raison' => 'hors_sujet']);
        $this->webhook(['from' => 'nouveau@exemple.ci', 'subject' => 'Question sur la formalisation', 'text' => 'Bonjour', 'message_id' => 'b2@x'])
            ->assertJson(['statut' => 'non_rattache']);
        $this->webhook(['from' => 'MAILER-DAEMON@x.ci', 'subject' => 'Undelivered Mail', 'text' => 'Newsletter non remise', 'message_id' => 'b3@x'])
            ->assertJson(['statut' => 'ignore', 'raison' => 'hors_sujet']);
        $this->assertSame(1, EmailNonRattache::count());
        $this->assertDatabaseMissing('journal_activites', ['action' => 'creation.email_ignore']);

        // Boîte dédiée : tout message non rattaché est conservé.
        config(['creation.reception.boite_partagee' => false]);
        $this->webhook(['from' => 'banque@exemple.ci', 'subject' => 'Relevé', 'text' => 'Votre relevé', 'message_id' => 'b4@x'])
            ->assertJson(['statut' => 'non_rattache', 'raison' => 'inconnu']);
    }

    public function test_diagnostic_de_mise_en_service(): void
    {
        config(['creation.reception.imap.password' => '', 'creation.confirmation.reply_to' => 'infos@dc-knowing.com', 'creation.reception.imap.username' => 'infos@dc-knowing.com']);
        $this->artisan('formalisation:verifier')
            ->expectsOutputToContain('Tables présentes')
            ->expectsOutputToContain('MAIL_MAILER=array')
            ->expectsOutputToContain('DCK_INBOUND_IMAP_PASSWORD')
            ->assertFailed();

        $this->artisan('formalisation:verifier', ['--email' => 'dev@exemple.ci'])->expectsOutputToContain('2 e-mails envoyés')->assertFailed();
        $envoyes = $this->envoyes();
        $this->assertCount(2, $envoyes);
        $this->assertStringContainsString('[CRE-0000-00000]', $envoyes[1]->getSubject());
        $this->assertSame(0, DossierCreation::count(), 'Le dossier d\'exemple n\'est pas enregistré.');
    }

    public function test_entetes_imap_utiles(): void
    {
        $entetes = \App\Services\BoiteReceptionImap::entetes("From: a@b\r\nAuto-Submitted: auto-replied\r\nContent-Type: multipart/report;\r\n report-type=delivery-status\r\nSubject: x");
        $this->assertSame(['auto-submitted' => 'auto-replied', 'content-type' => 'multipart/report; report-type=delivery-status'], $entetes);
    }

    public function test_message_imap_brut_converti_par_webklex(): void
    {
        $brut = implode("\r\n", [
            'From: =?UTF-8?Q?Awa_Kon=C3=A9?= <Awa@Exemple.ci>',
            'To: formalisation@dc-knowing.com',
            'Subject: =?UTF-8?Q?Re:_Nous_avons_bien_re=C3=A7u_[CRE-2026-00001]?=',
            'Date: Fri, 18 Dec 2026 10:20:00 +0000',
            'Message-ID: <brut-1@mail.exemple.ci>',
            'In-Reply-To: <cre-2026-00001.abc@dc-knowing.com>',
            'References: <cre-2026-00001.abc@dc-knowing.com> <autre@x>',
            'Auto-Submitted: no',
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="SEP"',
            '',
            '--SEP',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            '',
            'Voici ma pièce.',
            '--SEP',
            'Content-Type: application/pdf; name="CNI.pdf"',
            'Content-Disposition: attachment; filename="CNI.pdf"',
            'Content-Transfer-Encoding: base64',
            '',
            base64_encode("%PDF-1.4\n"),
            '--SEP--',
            '',
        ]);
        $message = \Webklex\PHPIMAP\Message::fromString($brut, \Webklex\PHPIMAP\Config::make(['options' => \App\Services\BoiteReceptionImap::OPTIONS]));
        $email = \App\Services\BoiteReceptionImap::convertir($message);

        $this->assertSame(['brut-1@mail.exemple.ci', 'awa@exemple.ci', 'Awa Koné'], [$email->messageId, $email->de, $email->deNom]);
        $this->assertSame('Re: Nous avons bien reçu [CRE-2026-00001]', $email->objet);
        $this->assertSame('cre-2026-00001.abc@dc-knowing.com', $email->inReplyTo);
        $this->assertSame(['autre@x'], $email->references);
        $this->assertSame('Voici ma pièce.', trim($email->texte));
        $this->assertFalse($email->estReponseAutomatique());
        $this->assertSame('CNI.pdf', $email->piecesJointes[0]['nom']);
        $this->assertSame("%PDF-1.4\n", $email->piecesJointes[0]['contenu']);
    }

    // ── Prospect sans réponse ────────────────────────────────────────

    public function test_cabinet_prevenu_apres_cinq_jours_sans_reponse(): void
    {
        $d = $this->confirmer($this->deposer());
        $this->viderEnvois();

        $this->travel(4)->days();
        $this->artisan('creation:alerter-sans-reponse')->assertSuccessful();
        $this->assertCount(0, $this->envoyes());

        $this->travel(1)->days();
        $this->artisan('creation:alerter-sans-reponse');
        $this->artisan('creation:alerter-sans-reponse');
        $envoyes = $this->envoyes();
        $this->assertCount(1, $envoyes, 'Une seule alerte, au cabinet uniquement.');
        $this->assertSame(['equipe@dc-knowing.test'], $this->adresses($envoyes[0]->getTo()));
        $this->assertNotNull($d->fresh()->alerte_sans_reponse_le);
    }

    // ── Copie au cabinet et modèle de réponse (demande du 18/12/2026) ──

    public function test_confirmation_copiee_au_cabinet_avec_modele_de_reponse(): void
    {
        $this->confirmer($this->deposer());
        $mail = collect($this->envoyes())->first(fn (Email $e) => in_array(self::PROSPECT, $this->adresses($e->getTo()), true));
        $this->assertNotNull($mail);
        $this->assertSame(['formalisation@dc-knowing.com'], $this->adresses($mail->getBcc()));
        $this->assertSame(['formalisation@dc-knowing.com'], $this->adresses($mail->getReplyTo()));
        foreach ([$mail->getHtmlBody(), $mail->getTextBody()] as $corps) {
            $corps = html_entity_decode((string) $corps, ENT_QUOTES);
            $this->assertStringContainsString('joint / plus tard / je ne l\'ai pas', $corps);
            $this->assertStringContainsString('même si vous n\'avez pas encore tous les documents', $corps);
        }
    }

    public function test_copie_au_cabinet_desactivable_et_adresse_par_defaut(): void
    {
        config(['creation.confirmation.copie_cabinet' => false]);
        $this->confirmer($this->deposer());
        $mail = collect($this->envoyes())->first(fn (Email $e) => in_array(self::PROSPECT, $this->adresses($e->getTo()), true));
        $this->assertSame([], $mail->getBcc());

        // Sans réglage, le prospect répond à dcknowing@gmail.com.
        $config = require config_path('creation.php');
        $this->assertSame('dcknowing@gmail.com', $config['confirmation']['reply_to']);
    }

}

/** Boîte de réception simulée (relève IMAP). */
class BoiteSimulee implements BoiteReception
{
    public array $ranges = [];

    public array $avances = [];

    public array $echecs = [];

    public int $echecsMax = 3;

    public function __construct(public array $messages) {}

    public function nouveaux(int $limite): iterable
    {
        return array_values(array_filter(array_slice($this->messages, 0, $limite), fn ($m) => ! in_array($m[1], $this->avances, true)));
    }

    public function ranger(mixed $poignee): void
    {
        $this->ranges[] = $poignee;
    }

    public function avancer(mixed $poignee): void
    {
        $this->avances[] = $poignee;
    }

    public function echec(mixed $poignee): bool
    {
        $this->echecs[$poignee] = ($this->echecs[$poignee] ?? 0) + 1;

        return $this->echecs[$poignee] >= $this->echecsMax;
    }
}

/** Transport de test : refuse tout message adressé au prospect, garde les autres. */
class ProspectInjoignableTransport extends \Symfony\Component\Mailer\Transport\AbstractTransport
{
    /** @var Email[] */
    public static array $envoyes = [];

    public function __construct(private string $prospect)
    {
        parent::__construct();
    }

    protected function doSend(\Symfony\Component\Mailer\SentMessage $message): void
    {
        $original = $message->getOriginalMessage();
        if ($original instanceof Email && in_array($this->prospect, array_map(fn (Address $a) => $a->getAddress(), $original->getTo()), true)) {
            throw new \Symfony\Component\Mailer\Exception\TransportException('Boîte du prospect injoignable');
        }
        self::$envoyes[] = $original;
    }

    public function __toString(): string
    {
        return 'panne-prospect://';
    }
}
