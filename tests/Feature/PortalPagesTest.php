<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'accueil'      => ['/', 'Votre'],
            'offres'       => ['/nos-offres', 'Offres'],
            'cga'          => ['/cga', 'Centre de Gestion'],
            'formation'    => ['/formation', 'Formation'],
            'creation'     => ['/creation', 'entreprise'],
            'modification' => ['/modification', 'Type de modification'],
            'radiation'    => ['/radiation', 'Radiation'],
            'actualites'   => ['/actualites', 'La vie du'],
            'evenement'    => ['/actualites/journees-portes-ouvertes-2026', 'Portes ouvertes'],
        ];
    }

    #[DataProvider('pages')]
    public function test_chaque_page_du_portail_s_affiche(string $url, string $text): void
    {
        $this->get($url)->assertOk()->assertSee($text);
    }

    #[DataProvider('pages')]
    public function test_chaque_page_charge_le_design_system(string $url): void
    {
        $html = $this->get($url)->getContent();

        $this->assertTrue(
            str_contains($html, 'design-system.css') || str_contains($html, 'css/main.css'),
            "La page {$url} ne charge pas le design system."
        );
        // Design v3 : police Montserrat, animations du design, en-tête et pied de page communs, logo pour fond clair.
        $this->assertStringContainsString('css/dk-design.css', $html);
        $this->assertStringContainsString('family=Montserrat', $html);
        $this->assertStringContainsString('images/dk/logo-dc-knowing.png', $html);
        $this->assertStringContainsString('class="dk-header"', $html, 'Chaque page porte l\'en-tête commun.');
        $this->assertStringContainsString('class="dk-foot"', $html, 'Le pied de page doit être un bandeau noir.');
        foreach (['branding.css', 'Poppins', 'family=Sora', 'Plus+Jakarta+Sans', '#1e3a8a', '07 00 00 00 00'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $html, "« {$interdit} » ne doit plus apparaître sur {$url}.");
        }
    }

    public function test_le_bandeau_evenement_de_l_accueil_suit_le_calendrier(): void
    {
        // Avant l'événement : « à venir », lien vers la page de l'événement, pas de section JPO sur l'accueil.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 09:00', 'Africa/Abidjan'));
        $this->get('/')->assertOk()
            ->assertSee('À venir')
            ->assertSee('https://luma.com/adx35b73', false)
            ->assertDontSee('id="portes-ouvertes"', false);

        // Pendant : « en cours ».
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-17 11:00', 'Africa/Abidjan'));
        $this->get('/')->assertSee('En cours');

        // Après : plus de bandeau, mais l'événement reste dans les actualités, marqué « Terminé ».
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-19 08:00', 'Africa/Abidjan'));
        $this->get('/')->assertOk()->assertDontSee('class="event-banner"', false);
        $this->get('/actualites')->assertOk()->assertSee('Journées Portes Ouvertes')->assertSee('Terminé');
        $this->get('/actualites/journees-portes-ouvertes-2026')->assertOk()
            ->assertSee('Cet événement est terminé')
            ->assertDontSee('id="inscription"', false);
    }

    public function test_la_page_evenement_presente_dates_lieu_affiches_et_inscription(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 09:00', 'Africa/Abidjan'));
        $this->get('/actualites/journees-portes-ouvertes-2026')->assertOk()
            ->assertSeeInOrder(['Mercredi', '16', '08H30', 'Jeudi', '17', '10H30', 'Vendredi', '18', '08H30'])
            ->assertSee('Cocody Riviera 2, Collège André Malraux')
            ->assertSee('affiche-jpo-invitation.webp', false)
            ->assertSee('affiche-jpo-diagnostic.webp', false)
            ->assertSee('https://luma.com/adx35b73', false)
            ->assertDontSee('id="inscription"', false);
        $this->get('/actualites/evenement-inconnu')->assertNotFound();
    }

    public function test_le_menu_de_chaque_page_mene_aux_actualites(): void
    {
        foreach (['/', '/nos-offres', '/cga', '/formation', '/creation', '/modification', '/radiation'] as $url) {
            $this->get($url)->assertSee('href="' . route('actualites.index') . '"', false);
        }
    }

    public function test_les_anciennes_adresses_mortes_ne_repondent_plus(): void
    {
        foreach (['/simulateur', '/test-mail', '/faq', '/about'] as $url) {
            $this->get($url)->assertNotFound();
        }
        // Ancienne copie de l'accueil : redirection permanente vers l'équivalent exact (docs/seo/inventaire-urls.md).
        $this->get('/test-landing')->assertStatus(301)->assertRedirect('/');
    }

    public function test_ancienne_page_juridique_redirige_vers_les_offres(): void
    {
        $this->get('/juridique')->assertStatus(301)->assertRedirect('/nos-offres');
    }

    public function test_accueil_met_le_cga_en_avant(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('href="' . route('services.cga') . '">CGA</a>', $html, 'Le CGA doit figurer dans le menu.');
        $this->assertStringContainsString('Adhérer au CGA', $html);
        $this->assertStringContainsString('réduisez votre TEE de 50&nbsp;%', $html);
        $this->assertLessThan(strpos($html, 'Juridique & Corporate'), strpos($html, 'service-card-cga'), 'Le CGA précède les autres cartes.');
        $this->assertStringNotContainsString('class="service-link">Explorer', $html, 'Plus de lien « Explorer » ambigu.');
    }

    public function test_la_page_creation_renvoie_vers_modification_et_radiation(): void
    {
        $this->get('/creation')->assertOk()
            ->assertSee(route('services.modification'), false)
            ->assertSee(route('services.radiation'), false);
    }

    public function test_les_pages_legales_repondent_et_figurent_dans_le_pied_de_page(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        foreach (['/mentions-legales', '/cgu', '/cgv', '/politique-de-confidentialite'] as $url) {
            $this->get($url)->assertOk();
            $this->assertStringContainsString($url, $home);
        }
    }
}
