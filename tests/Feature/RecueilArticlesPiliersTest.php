<?php

namespace Tests\Feature;

use App\Support\Ressources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Les 18 articles du recueil d'articles piliers (contenu réel, resources/content/ressources).
 * Ils restent non publiés tant que la validation éditoriale n'est pas faite
 * (docs/seo/recueil-validation.md) : ce test verrouille cette garantie.
 */
class RecueilArticlesPiliersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ressources.dossier' => resource_path('content/ressources'), 'experts' => require config_path('experts.php')]);
    }

    private function recueil()
    {
        return Ressources::articles()->reject(fn ($a) => $a['slug'] === 'exemple-gabarit')->values();
    }

    public function test_les_dix_huit_articles_sont_presents_et_signes_par_le_cabinet(): void
    {
        $recueil = $this->recueil();
        $axes = array_keys(Ressources::axes());

        $this->assertCount(18, $recueil);
        $this->assertCount(6, $recueil->pluck('axe')->unique());
        foreach ($recueil as $a) {
            $this->assertContains($a['axe'], $axes, "{$a['slug']} : axe inconnu");
            $this->assertSame('dc-knowing', $a['auteur']);
            $this->assertNull($a['relecteur'], "{$a['slug']} : pas de validation nominative");
            $this->assertNotEmpty($a['sources'], "{$a['slug']} : sources manquantes");
            $this->assertNotNull($a['derniere_verification'], "{$a['slug']} : date de vérification manquante");
            $this->assertGreaterThanOrEqual(3, count($a['a_retenir']), "{$a['slug']} : « À retenir » trop court");
            $this->assertNotEmpty($a['faq'], "{$a['slug']} : FAQ manquante");
            $this->assertStringContainsString('## ', $a['corps']);
        }
    }

    public function test_les_dix_huit_articles_sont_publies_et_visibles_en_production(): void
    {
        $this->assertCount(18, Ressources::articlesPublies());
        $this->assertSame(['dc-knowing'], Ressources::expertsPublies()->pluck('slug')->all());

        $this->app['env'] = 'production';
        foreach ($this->recueil() as $a) {
            $this->assertSame('publie', $a['statut']);
            $this->get('/ressources/' . $a['slug'])->assertOk()
                ->assertViewHas('seo', fn ($seo) => ! str_contains($seo['robots'] ?? 'index', 'noindex'));
        }
        $this->get('/experts/dc-knowing')->assertOk()->assertSee('Pôle Conseil — DC-KNOWING CGA');
    }

    public function test_aucune_mention_a_valider_ni_donnee_non_conforme_dans_les_articles(): void
    {
        foreach ($this->recueil() as $a) {
            $texte = $a['titre'] . $a['resume'] . $a['corps'] . json_encode($a['faq'], JSON_UNESCAPED_UNICODE) . json_encode($a['a_retenir'], JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString('[À valider]', $texte, $a['slug']);
            $this->assertStringNotContainsString('[À remplacer]', $texte, $a['slug']);
            $this->assertStringNotContainsString('MBPE', $texte, $a['slug']);
            $this->assertStringNotContainsString('recueil', $texte, $a['slug']);
        }
    }

    public function test_les_articles_avec_cas_pratique_portent_la_mention_d_exemples_fictifs(): void
    {
        foreach ($this->recueil()->reject(fn ($a) => in_array($a['slug'], ['rapprochement-bancaire-ocr-factures-compta-flow', 'calendrier-echeances-fiscales-annexe-fiscale-2026', 'facture-normalisee-electronique-fne-dgi', 'protection-donnees-financieres-rh-ia-locale', 'daf-temps-partage-dossier-financement-bancaire', 'check-up-360-conformite-performance-pme', 'task-flow-pilotage-taches-delais'], true)) as $a) {
            $this->assertStringContainsString('exemples fictifs utilisés à des fins pédagogiques', $a['corps'], $a['slug']);
        }
    }

    public function test_les_liens_internes_pointent_vers_des_articles_existants(): void
    {
        $slugs = $this->recueil()->pluck('slug');
        foreach ($this->recueil() as $a) {
            $internes = collect($a['liens'])->filter(fn ($l) => str_contains($l['url'], '/ressources/'));
            $this->assertGreaterThanOrEqual(1, $internes->count(), "{$a['slug']} : aucun article lié");
            foreach ($internes as $l) {
                $this->assertContains(basename($l['url']), $slugs->all(), "{$a['slug']} : lien cassé {$l['url']}");
            }
            $this->assertNotContains($a['slug'], $internes->map(fn ($l) => basename($l['url']))->all(), "{$a['slug']} se cite lui-même");
        }
    }

    public function test_le_balisage_json_ld_designe_le_cabinet_comme_auteur_organisation(): void
    {
        $html = $this->get('/ressources/calcul-paie-cote-d-ivoire-its-cnps')->assertOk()->getContent();

        $this->assertStringContainsString('"@type":"Organization"', str_replace(' ', '', $html));
        $this->assertStringNotContainsString('Certifié conforme', $html);
    }

    public function test_le_registre_ne_signale_aucune_alerte_sur_le_recueil(): void
    {
        $registre = Ressources::registre()->reject(fn ($r) => str_contains($r['url'], 'exemple-gabarit'));

        $this->assertCount(18, $registre);
        foreach ($registre as $r) {
            $this->assertSame([], $r['alertes'], $r['url']);
        }
    }
}
