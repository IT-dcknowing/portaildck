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
            'juridique'    => ['/juridique', 'Juridique'],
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
        // Charte v2 : habillage commun, polices Sora / Plus Jakarta Sans, logo pour fond clair.
        $this->assertStringContainsString('css/portal.css', $html);
        $this->assertStringContainsString('family=Sora', $html);
        $this->assertStringContainsString('Plus+Jakarta+Sans', $html);
        $this->assertStringContainsString('logo-dc-knowing-noir.png', $html);
        $this->assertStringContainsString('dck-band-dark', $html, 'Le pied de page doit être un bandeau noir.');
        foreach (['branding.css', 'Poppins', 'Montserrat', '#1e3a8a', '07 00 00 00 00'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $html, "« {$interdit} » ne doit plus apparaître sur {$url}.");
        }
    }

    public function test_la_section_portes_ouvertes_s_affiche_puis_disparait_apres_l_evenement(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-10 09:00', 'Africa/Abidjan'));
        $this->get('/')->assertOk()
            ->assertSee('id="portes-ouvertes"', false)
            ->assertSee('Cocody Riviera 2, Collège André Malraux')
            ->assertSeeInOrder(['16', '17', '18', 'Décembre']);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-19 08:00', 'Africa/Abidjan'));
        $this->get('/')->assertOk()->assertDontSee('id="portes-ouvertes"', false);
    }

    public function test_les_anciennes_adresses_mortes_ne_repondent_plus(): void
    {
        foreach (['/simulateur', '/test-mail', '/test-landing', '/faq', '/about'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }
}
