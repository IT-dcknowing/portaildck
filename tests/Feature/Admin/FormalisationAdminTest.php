<?php

namespace Tests\Feature\Admin;

use App\Models\DossierCreation;
use App\Models\DossierMessage;
use App\Models\EmailNonRattache;
use App\Models\User;
use App\Services\CreationDossiers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/** Back-office des demandes de formalisation suivies par e-mail (docs/creation/back-office.md). */
class FormalisationAdminTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'secret-de-test-0123456789';

    private User $admin;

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
        $this->admin = User::create(['name' => 'Conseillère Test', 'email' => 'conseil@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'admin']);
    }

    /** @return Email[] */
    private function envoyes(): array
    {
        return array_values(array_map(fn ($s) => $s->getOriginalMessage(), iterator_to_array(app('mailer')->getSymfonyTransport()->messages())));
    }

    private function adresses(array $liste): array
    {
        return array_map(fn (Address $a) => $a->getAddress(), $liste);
    }

    /** Demande déposée par le formulaire, puis confirmation envoyée (+5 minutes). */
    private function dossier(array $plus = [], bool $confirmer = true): DossierCreation
    {
        $this->from('/creation')->post('/creation', array_merge([
            'formejuridique' => 'sarl', 'denomination' => 'AWA COIFFURE SARL', 'capital' => '1000000', 'nombre_associes' => '2',
            'objet_social' => 'Coiffure', 'nom' => 'Awa Koné', 'siege_social' => 'Cocody', 'ville' => 'Abidjan',
            'duree' => '99', 'email' => 'awa@exemple.ci', 'telephone' => '0700000000',
        ], $plus))->assertRedirect('/creation');
        $d = DossierCreation::latest('id')->firstOrFail();
        if ($confirmer) {
            $this->travel(5)->minutes();
            $this->artisan('creation:envoyer-confirmations');
        }
        app('mailer')->getSymfonyTransport()->flush();

        return $d->fresh();
    }

    private function repondre(DossierCreation $d, array $plus = []): void
    {
        $this->withHeaders(['X-Webhook-Secret' => self::SECRET])->postJson('/webhooks/email-entrant', array_merge([
            'from' => $d->client_email, 'subject' => 'Re: ['.$d->reference.']', 'text' => 'Voici mes documents.',
            'message_id' => 'rep-'.uniqid().'@x',
            'attachments' => [['filename' => 'CNI.pdf', 'content_type' => 'application/pdf', 'content' => base64_encode("%PDF-1.4 CNI\n")]],
        ], $plus))->assertOk();
    }

    public function test_acces_refuse_sans_connexion(): void
    {
        $d = $this->dossier([], false);
        $this->get('/admin/creations')->assertRedirect(route('admin.login'));
        $this->get('/admin/creations/'.$d->id)->assertRedirect(route('admin.login'));
        $this->get('/admin/creations/emails-non-rattaches')->assertRedirect(route('admin.login'));
        $this->post('/admin/creations/'.$d->id.'/pieces-manquantes', ['message' => 'x'])->assertRedirect(route('admin.login'));
        $this->get('/admin/profil')->assertRedirect(route('admin.login'));

        $client = User::create(['name' => 'Client', 'email' => 'client@example.test', 'password' => 'motdepasse-solide-12', 'role' => 'client']);
        $this->actingAs($client)->get('/admin/creations')->assertRedirect(route('admin.login'));
    }

    public function test_liste_filtres_compteurs_et_reponse_non_lue(): void
    {
        $a = $this->dossier();
        $b = $this->dossier(['email' => 'yao@exemple.ci', 'nom' => 'Yao Kouassi', 'denomination' => 'YAO TRANSPORT']);
        $this->repondre($a);

        $this->actingAs($this->admin)->get('/admin/creations')->assertOk()
            ->assertSee($a->reference)->assertSee($b->reference)
            ->assertSee('1 non lue(s)')->assertSee('Documents reçus')->assertSee('En attente de réponse du prospect');
        $this->get('/admin/creations?vue=non_lues')->assertSee($a->reference)->assertDontSee($b->reference);
        $this->get('/admin/creations?statut=attente_reponse')->assertSee($b->reference)->assertDontSee($a->reference);
        $this->get('/admin/creations?q=YAO')->assertSee($b->reference)->assertDontSee($a->reference);
        $this->get('/admin/creations?vue=a_examiner')->assertSee($a->reference)->assertDontSee($b->reference);
    }

    public function test_fiche_complete_et_pieces_jointes_telechargeables(): void
    {
        $d = $this->dossier();
        $this->repondre($d, ['text' => "Mon capital sera libéré en deux fois.\n\nLe 18 déc. 2026, DC-KNOWING a écrit :\n> ancien message"]);
        $rep = DossierMessage::where('sens', 'entrant')->sole();

        $this->actingAs($this->admin)->get('/admin/creations/'.$d->id)->assertOk()
            ->assertSee('Demande initiale')->assertSee('Forme juridique')->assertSee('Capital social (FCFA)')->assertSee('AWA COIFFURE SARL')
            ->assertSee('Email de confirmation')->assertSee($d->messages()->where('type', 'confirmation')->value('message_id'))
            ->assertSee('Mon capital sera libéré en deux fois.')->assertSee('Afficher le message complet')
            ->assertSee('CNI.pdf')->assertSee('Nouveau')
            ->assertSee('Demander des pièces manquantes')->assertSee('Documents attendus')->assertSee('Historique');
        $this->assertNotNull($rep->fresh()->lu_le, 'Ouvrir la fiche marque les réponses comme lues.');

        $this->get(route('admin.creations.piece', [$d, $rep, 0]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $telechargement = $this->get(route('admin.creations.piece', [$d, $rep, 0, 'telecharger' => 1]));
        $telechargement->assertOk()->assertDownload('CNI.pdf');
        $this->assertSame("%PDF-1.4 CNI\n", $telechargement->streamedContent());
        $this->get(route('admin.creations.piece', [$d, $rep, 5]))->assertNotFound();

        $autre = $this->dossier(['email' => 'yao@exemple.ci']);
        $this->get(route('admin.creations.piece', [$autre, $rep, 0]))->assertNotFound();
        $this->assertDatabaseHas('journal_activites', ['action' => 'creation.piece_consultee']);
    }

    public function test_changement_de_statut_manuel(): void
    {
        $d = $this->dossier();
        $this->actingAs($this->admin)->post(route('admin.creations.statut', $d), ['statut' => 'offre_a_preparer', 'note' => 'Dossier complet'])
            ->assertRedirect(route('admin.creations.show', $d))->assertSessionHas('status');
        $this->assertSame('offre_a_preparer', $d->fresh()->statut);
        $this->assertDatabaseHas('dossier_evenements', ['dossier_id' => $d->id, 'statut_apres' => 'offre_a_preparer', 'message' => 'Offre à préparer : Dossier complet', 'user_id' => $this->admin->id]);
        $this->assertDatabaseHas('journal_activites', ['action' => 'creation.statut', 'cible_libelle' => $d->reference]);

        // Les statuts automatiques ne se posent pas à la main.
        $this->post(route('admin.creations.statut', $d), ['statut' => 'documents_recus'])->assertSessionHasErrors('statut');
        // Une réponse arrivée après ne change plus le statut posé par le cabinet.
        $this->repondre($d);
        $this->assertSame('offre_a_preparer', $d->fresh()->statut);
    }

    public function test_demande_de_pieces_manquantes_par_email(): void
    {
        $d = $this->dossier();
        $this->repondre($d, ['message_id' => 'derniere-reponse@x']);
        app('mailer')->getSymfonyTransport()->flush();

        $this->actingAs($this->admin)->post(route('admin.creations.pieces_manquantes', $d), [
            'manquantes' => ['plan_localisation', 'casier', 'inconnue'], 'autre' => 'Répartition des parts',
            'message' => 'Merci pour votre réponse. Il nous manque encore ces éléments.',
        ])->assertRedirect(route('admin.creations.show', $d).'#fil')->assertSessionHas('status');

        $mails = $this->envoyes();
        $this->assertCount(1, $mails);
        $mail = $mails[0];
        $this->assertSame(['awa@exemple.ci'], $this->adresses($mail->getTo()));
        $this->assertStringContainsString('['.$d->reference.']', $mail->getSubject());
        $this->assertSame(['formalisation@dc-knowing.com'], $this->adresses($mail->getReplyTo()));
        $this->assertSame(['derniere-reponse@x'], $mail->getHeaders()->get('In-Reply-To')->getIds());
        $html = html_entity_decode($mail->getHtmlBody(), ENT_QUOTES);
        $this->assertStringContainsString('Plan de localisation du local', $html);
        $this->assertStringContainsString('Répartition des parts', $html);
        $this->assertStringContainsString('Il nous manque encore ces éléments.', $html);
        $this->assertStringNotContainsString('Certificat de résidence', $html);

        $d->refresh();
        $this->assertSame('attente_reponse', $d->statut);
        $envoi = $d->messages()->where('type', 'pieces_manquantes')->sole();
        $this->assertSame($this->admin->id, $envoi->user_id);

        // La réponse du prospect à cet e-mail revient au dossier par son Message-ID.
        $this->withHeaders(['X-Webhook-Secret' => self::SECRET])->postJson('/webhooks/email-entrant', [
            'from' => 'autre@gmail.com', 'subject' => 'RE: éléments', 'text' => 'Voici le plan', 'message_id' => 'suite@x', 'in_reply_to' => '<'.$envoi->message_id.'>',
        ])->assertJson(['statut' => 'rattache', 'reference' => $d->reference]);

        $this->post(route('admin.creations.pieces_manquantes', $d), ['message' => ''])->assertSessionHas('erreur');
    }

    public function test_renvoi_de_la_confirmation_et_envoi_manuel_apres_echecs(): void
    {
        $d = $this->dossier([], false);
        $d->forceFill(['confirmation_tentatives' => 5, 'confirmation_erreur' => 'TransportException : panne'])->save();

        $this->actingAs($this->admin)->get('/admin/creations/'.$d->id)->assertSee('Envoi automatique arrêté')->assertSee('Envoyer maintenant');
        $this->post(route('admin.creations.confirmation', $d))->assertSessionHas('status');
        $d->refresh();
        $this->assertNotNull($d->confirmation_envoyee_le);
        $this->assertSame('attente_reponse', $d->statut);
        $this->assertNull($d->confirmation_erreur);

        $this->post(route('admin.creations.confirmation', $d))->assertSessionHas('status');
        $this->assertSame(2, $d->messages()->where('type', 'confirmation')->count());
        $this->assertCount(2, $this->envoyes());
        $this->assertDatabaseHas('journal_activites', ['action' => 'creation.confirmation_renvoyee']);
    }

    public function test_rattachement_manuel_et_ecart_des_emails_non_rattaches(): void
    {
        $d = $this->dossier();
        foreach (['inconnu-1@x', 'inconnu-2@x'] as $id) {
            $this->withHeaders(['X-Webhook-Secret' => self::SECRET])->postJson('/webhooks/email-entrant', [
                'from' => 'cousin@gmail.com', 'subject' => 'Documents de ma cousine', 'text' => 'Voici le bail pour sa demande de formalisation', 'message_id' => $id,
                'attachments' => [['filename' => 'bail.pdf', 'content' => base64_encode('%PDF bail')]],
            ])->assertJson(['statut' => 'non_rattache']);
        }
        [$premier, $second] = EmailNonRattache::orderBy('id')->get()->all();

        $this->actingAs($this->admin)->get('/admin/creations/emails-non-rattaches')->assertOk()
            ->assertSee('Documents de ma cousine')->assertSee('bail.pdf')->assertSee('Rattacher à ce dossier');
        $this->get(route('admin.creations.emails.piece', [$premier, 0]))->assertOk();

        $this->post(route('admin.creations.emails.rattacher', $premier), ['reference' => 'CRE-2026-99999'])->assertSessionHasErrors('reference');
        $this->post(route('admin.creations.emails.rattacher', $premier), ['reference' => strtolower($d->reference)])
            ->assertRedirect(route('admin.creations.show', $d).'#fil');

        $premier->refresh();
        $this->assertSame($d->id, $premier->dossier_id);
        $this->assertNotNull($premier->traite_le);
        $rep = $d->messages()->where('sens', 'entrant')->sole();
        $this->assertSame(['cousin@gmail.com', 'inconnu-1@x'], [$rep->de, $rep->message_id]);
        $this->assertSame('documents_recus', $d->fresh()->statut);
        $this->get(route('admin.creations.piece', [$d, $rep, 0]))->assertOk();
        // Déjà traité : pas de second rattachement ; le même message reçu à nouveau est un doublon.
        $this->post(route('admin.creations.emails.rattacher', $premier), ['reference' => $d->reference])->assertSessionHas('erreur');
        $this->withHeaders(['X-Webhook-Secret' => self::SECRET])->postJson('/webhooks/email-entrant', ['from' => 'cousin@gmail.com', 'subject' => 'x', 'message_id' => 'inconnu-1@x'])
            ->assertJson(['statut' => 'doublon']);

        $this->post(route('admin.creations.emails.ecarter', $second))->assertSessionHas('status');
        $this->assertNotNull($second->fresh()->traite_le);
        $this->get('/admin/creations/emails-non-rattaches')->assertSee('Aucun e-mail à traiter.');
        $this->get('/admin/creations/emails-non-rattaches?vue=tous')->assertSee('Écarté')->assertSee($d->reference);
    }

    public function test_attribution_du_conseiller_et_documents_coches(): void
    {
        $d = $this->dossier();
        $this->actingAs($this->admin)->post(route('admin.creations.conseiller', $d), ['conseiller_id' => $this->admin->id])->assertSessionHas('status');
        $this->assertSame($this->admin->id, $d->fresh()->conseiller_id);

        $this->post(route('admin.creations.pieces', $d), ['recues' => ['identite', 'local', 'statuts-inexistant']])->assertSessionHas('status');
        $this->assertSame(['identite', 'local'], $d->fresh()->pieces_recues);

        // Notifications suivantes : au conseiller du dossier, plus à l'équipe.
        app('mailer')->getSymfonyTransport()->flush();
        $this->repondre($d);
        $this->assertSame(['conseil@example.test'], $this->adresses($this->envoyes()[0]->getTo()));
    }

    public function test_tableau_de_bord_indicateurs_formalisation(): void
    {
        $this->dossier();
        $repondu = $this->dossier(['email' => 'yao@exemple.ci']);
        $this->repondre($repondu);
        $echec = $this->dossier(['email' => 'zoe@exemple.ci'], false);
        $echec->forceFill(['confirmation_tentatives' => 5])->save();
        $this->withHeaders(['X-Webhook-Secret' => self::SECRET])->postJson('/webhooks/email-entrant', ['from' => 'x@y.ci', 'subject' => 'Ma formalisation', 'text' => 'x', 'message_id' => 'nr@x']);

        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSeeInOrder(['1', 'Formalisation : en attente de réponse du prospect'])
            ->assertSee('Formalisation : réponses reçues à examiner')
            ->assertSee('E-mails reçus non rattachés')
            ->assertSee('dont 1 arrêté(s), à renvoyer');
        $this->get('/admin/creations?vue=echecs')->assertSee($echec->reference)->assertSee('Échec (5 essais)');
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
