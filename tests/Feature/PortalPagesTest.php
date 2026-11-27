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
        $this->assertStringNotContainsString('branding.css', $html);
        $this->assertStringNotContainsString('Poppins', $html);
    }

    public function test_les_anciennes_adresses_mortes_ne_repondent_plus(): void
    {
        foreach (['/simulateur', '/test-mail', '/test-landing', '/faq', '/about'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }
}
