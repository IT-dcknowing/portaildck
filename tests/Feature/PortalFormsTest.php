<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Mime\Address;
use Tests\TestCase;

/**
 * Chaque formulaire doit : enregistrer la demande, prévenir l'équipe
 * (avec le client en « répondre à ») et envoyer une confirmation au client.
 */
class PortalFormsTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT = 'client@exemple.ci';

    protected function setUp(): void
    {
        parent::setUp();
        config(['dck.notify_recipients' => ['equipe@dc-knowing.test', 'direction@dc-knowing.test']]);
    }

    /** Messages envoyés pendant le test (mailer « array »). */
    private function sentMessages(): array
    {
        return array_map(
            fn ($sent) => $sent->getOriginalMessage(),
            iterator_to_array(app('mailer')->getSymfonyTransport()->messages())
        );
    }

    private function addresses(array $list): array
    {
        return array_map(fn (Address $a) => $a->getAddress(), $list);
    }

    /** Vérifie l'e-mail équipe + la confirmation client. */
    private function assertTeamAndClientNotified(string $subjectPart, string $mustContain): void
    {
        $messages = $this->sentMessages();
        $this->assertCount(2, $messages, 'Il faut exactement 2 e-mails : équipe + client.');

        [$team, $client] = $messages;

        $this->assertSame(['equipe@dc-knowing.test', 'direction@dc-knowing.test'], $this->addresses($team->getTo()));
        $this->assertSame([self::CLIENT], $this->addresses($team->getReplyTo()));
        $this->assertStringContainsString($subjectPart, $team->getSubject());
        $this->assertStringContainsString($mustContain, $team->getHtmlBody());

        $this->assertSame([self::CLIENT], $this->addresses($client->getTo()));
        $this->assertStringContainsString('demande bien reçue', $client->getSubject());
        $this->assertStringContainsString('Demande bien reçue', $client->getHtmlBody());
    }

    // ── CGA ───────────────────────────────────────────────────────────────
    // Le formulaire en 8 étapes (/cga/store) est remplacé par l'adhésion en ligne
    // (/cga/inscription, ticket) : voir tests/Feature/AdhesionCgaTest.php.
    public function test_l_ancien_envoi_cga_renvoie_vers_l_inscription_en_ligne(): void
    {
        $this->post('/cga/store', ['entreprise' => 'ACME CI', 'email' => self::CLIENT])
            ->assertStatus(303)
            ->assertRedirect(route('cga.inscription'))
            ->assertSessionHas('error');
        $this->assertCount(0, $this->sentMessages());
    }

    // ── Création ──────────────────────────────────────────────────────────
    public function test_demande_de_creation(): void
    {
        $this->from('/creation')->post('/creation', [
            'formejuridique' => 'sarl', 'denomination' => 'ACME SARL', 'capital' => '1000000', 'nombre_associes' => '2',
            'objet_social' => 'Commerce général', 'nom' => 'Awa Koné', 'siege_social' => 'Cocody', 'ville' => 'Abidjan',
            'duree' => '99', 'email' => self::CLIENT, 'telephone' => '0700000000', 'certification' => '1',
        ])->assertRedirect('/creation/confirmation');

        $this->assertDatabaseHas('entreprises', ['denomination_sociale' => 'ACME SARL', 'email' => self::CLIENT]);
        // Équipe + accusé de réception, puis le dossier de création : e-mail « pièces et paiement »
        // au client et notification de la nouvelle demande (équipe, faute de conseiller attribué).
        $messages = $this->sentMessages();
        $this->assertCount(4, $messages);
        $this->assertStringContainsString('Nouvelle demande de création : ACME SARL', $messages[0]->getSubject());
        $this->assertSame([self::CLIENT], $this->addresses($messages[0]->getReplyTo()));
        $this->assertStringContainsString('demande bien reçue', $messages[1]->getSubject());
        $this->assertSame([self::CLIENT], $this->addresses($messages[2]->getTo()));
        $this->assertStringContainsString('pièces et paiement', $messages[2]->getSubject());
        $this->assertSame(['equipe@dc-knowing.test', 'direction@dc-knowing.test'], $this->addresses($messages[3]->getTo()));
    }

    // ── Modification ──────────────────────────────────────────────────────
    public function test_demande_de_modification(): void
    {
        $this->from('/modification')->post('/modification', [
            'type_modification' => 'siege', 'forme_juridique' => 'sarl', 'denomination' => 'ACME', 'capital' => '1000000',
            'nb_associes' => '2', 'objet' => 'Transfert du siège à Marcory', 'ville' => 'Abidjan', 'siege' => 'Cocody',
            'nom' => 'Awa Koné', 'email' => self::CLIENT, 'telephone' => '0700000000',
        ])->assertRedirect('/modification')->assertSessionHas('success');

        $this->assertDatabaseHas('modifications_entreprise', [
            'denomination_sociale' => 'ACME', 'type_modification' => 'siege', 'email' => self::CLIENT,
        ]);
        $this->assertTeamAndClientNotified('Nouvelle demande de modification : ACME', 'Transfert de siège social');
    }

    // ── Radiation ─────────────────────────────────────────────────────────
    public function test_demande_de_radiation(): void
    {
        $this->from('/radiation')->post('/radiation', [
            'company_name' => 'ACME', 'siret' => 'CI-ABJ-1', 'legal_form' => 'other', 'custom_legal_form' => 'GIE',
            'reason' => 'Cessation d’activité', 'date_radiation' => '2026-12-31',
            'contact_name' => 'Awa Koné', 'contact_email' => self::CLIENT, 'contact_phone' => '0700000000',
        ])->assertRedirect('/radiation')->assertSessionHas('success');

        $this->assertDatabaseHas('radiations', ['company_name' => 'ACME', 'legal_form' => 'GIE', 'contact_phone' => '0700000000']);
        $this->assertTeamAndClientNotified('Nouvelle demande de radiation : ACME', 'GIE');
    }

    // ── Formulaires AJAX (JSON) ───────────────────────────────────────────
    public function test_demande_de_contact(): void
    {
        $this->postJson('/contact/submit', [
            'nom' => 'Awa Koné', 'email' => self::CLIENT, 'telephone' => '07', 'entreprise' => 'ACME', 'besoin' => 'Tenue comptable',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertTeamAndClientNotified('Nouvelle demande de contact : Awa Koné', 'Tenue comptable');
    }

    public function test_pre_inscription_formation(): void
    {
        $this->postJson('/formation/submit', [
            'nom' => 'Awa Koné', 'email' => self::CLIENT, 'telephone' => '07', 'ville' => 'Abidjan', 'formation' => 'Fiscalité',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertTeamAndClientNotified('Nouvelle pré-inscription formation : Fiscalité', 'Abidjan');
    }

    public function test_demande_de_devis(): void
    {
        $this->postJson('/quote/submit', [
            'client' => 'Awa Koné', 'email' => self::CLIENT, 'tel' => '07', 'entreprise' => 'ACME',
            'offre' => 'Formule Croissance', 'montant' => 250000, 'id' => 'DEV-1',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertTeamAndClientNotified('Nouvelle demande de devis : Formule Croissance', '250 000');
    }

    public function test_formulaire_ajax_invalide_renvoie_un_message_lisible(): void
    {
        // Même sans en-tête « Accept: application/json » (cas des pages du site).
        $this->post('/contact/submit', ['nom' => 'Awa', 'email' => 'faux'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Le champ « e-mail » doit être une adresse e-mail valide.']);

        $this->assertCount(0, $this->sentMessages());
    }

    // ── Inscription à un événement ─────────────────────────────────────────
    public function test_inscription_aux_journees_portes_ouvertes(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 09:00', 'Africa/Abidjan'));

        $this->postJson('/actualites/journees-portes-ouvertes-2026/inscription', [
            'jour' => '17', 'nom' => 'Awa Koné', 'email' => self::CLIENT, 'telephone' => '0700000000', 'entreprise' => 'ACME',
        ])->assertOk()->assertJson(['success' => true, 'message' => 'Votre place est réservée pour le Jeudi 17 décembre à 10H30.']);

        $this->assertDatabaseHas('inscriptions_evenements', [
            'evenement' => 'journees-portes-ouvertes-2026', 'jour' => '17', 'email' => self::CLIENT,
        ]);
        $this->assertTeamAndClientNotified('Inscription Journées Portes Ouvertes : Awa Koné (Jeudi 17)', 'Jeudi 17 décembre à 10H30');
    }

    public function test_inscription_refusee_pour_un_jour_inexistant_ou_apres_l_evenement(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 09:00', 'Africa/Abidjan'));
        $this->postJson('/actualites/journees-portes-ouvertes-2026/inscription', [
            'jour' => '20', 'nom' => 'Awa', 'email' => self::CLIENT, 'telephone' => '07',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-20 09:00', 'Africa/Abidjan'));
        $this->postJson('/actualites/journees-portes-ouvertes-2026/inscription', [
            'jour' => '17', 'nom' => 'Awa', 'email' => self::CLIENT, 'telephone' => '07',
        ])->assertStatus(422)->assertJson(['message' => 'Cet événement est terminé : les inscriptions sont closes.']);

        $this->assertCount(0, $this->sentMessages());
    }
}
