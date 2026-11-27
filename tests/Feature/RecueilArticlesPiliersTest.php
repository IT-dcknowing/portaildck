<?php

namespace Tests\Feature;

use App\Support\Ressources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Les 18 articles du recueil d'articles piliers (contenu réel, resources/content/ressources).
 * Ils restent non publiés tant que la validation éditoriale n'est pas faite
 * (docs/seo/recueil-points-a-valider.md) : ce test verrouille cette garantie.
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

    public function test_les_dix_huit_articles_sont_presents_et_rattaches_a_un_axe_et_un_auteur_declares(): void
    {
        $recueil = $this->recueil();
        $axes = array_keys(Ressources::axes());

        $this->assertCount(18, $recueil);
        $this->assertCount(6, $recueil->pluck('axe')->unique());
        foreach ($recueil as $a) {
            $this->assertContains($a['axe'], $axes, "{$a['slug']} : axe inconnu");
            $this->assertNotNull(config("experts.{$a['auteur']}"), "{$a['slug']} : auteur non déclaré");
            $this->assertSame('directeur-general', $a['relecteur']);
            $this->assertNotEmpty($a['sources'], "{$a['slug']} : sources manquantes");
            $this->assertGreaterThanOrEqual(3, count($a['a_retenir']), "{$a['slug']} : « À retenir » trop court");
            $this->assertNotEmpty($a['faq'], "{$a['slug']} : FAQ manquante");
            $this->assertStringContainsString('## ', $a['corps']);
        }
    }

    public function test_aucun_article_du_recueil_n_est_publie_ni_visible_en_production(): void
    {
        $this->assertTrue(Ressources::articlesPublies()->isEmpty());
        $this->assertTrue(Ressources::expertsPublies()->isEmpty());

        $this->app['env'] = 'production';
        foreach ($this->recueil() as $a) {
            $this->assertSame('a_verifier', $a['statut'], "{$a['slug']} doit rester « à vérifier » tant que non validé");
            $this->get('/ressources/' . $a['slug'])->assertNotFound();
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

    public function test_apercu_local_des_dix_huit_articles_avec_bandeau_noindex_et_sans_donnee_inventee(): void
    {
        $this->app['env'] = 'local';
        foreach ($this->recueil() as $a) {
            $reponse = $this->get('/ressources/' . $a['slug'])->assertOk()
                ->assertSee('Aperçu local uniquement')
                ->assertViewHas('seo', fn ($seo) => $seo['robots'] === 'noindex,follow');
            $this->assertStringNotContainsString('Certifié conforme', $reponse->getContent());
        }
    }

    public function test_le_registre_signale_les_points_a_valider(): void
    {
        $alertes = Ressources::registre()->where('statut', 'a_verifier')->flatMap(fn ($r) => $r['alertes']);

        $this->assertTrue($alertes->contains(fn ($m) => str_contains($m, '[À valider]')));
        $this->assertTrue($alertes->contains(fn ($m) => str_contains($m, 'non publié')));
    }
}
