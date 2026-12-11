<?php

namespace App\Http\Controllers;

use App\Support\Publications;
use App\Support\Ressources;
use Illuminate\Support\Str;

/**
 * Centre de ressources : liste par axe, articles experts, profils d'auteurs.
 * Les balises <head> viennent de `$seo` (partial du lot SEO) ; le JSON-LD propre
 * à la page est émis dans le <body> par les vues.
 */
class RessourcesController extends Controller
{
    public function index()
    {
        // Articles Markdown + articles publiés depuis le back-office (même tri : mise à jour la plus récente d'abord).
        $publies = Ressources::articlesPublies();
        $publications = Publications::articlesPourListe();
        if ($publications->isNotEmpty()) {
            $publies = $publies->concat($publications)->sortByDesc(fn ($a) => $a['mis_a_jour'] . ' ' . $a['titre'])->values();
        }
        $base = Ressources::base();

        return view('ressources.index', [
            'axes'     => Ressources::parAxe($publies),
            'total'    => $publies->count(),
            // Aperçu local uniquement : contenus non publiés et alertes du registre.
            'registre' => Ressources::apercuAutorise() ? Ressources::registre()->where('visible', false)->values() : collect(),
            'seo'      => array_filter([
                'title'       => 'Centre de ressources',
                'description' => 'Articles experts du cabinet DC-KNOWING : fiscalité, comptabilité OHADA, paie et RH, juridique.',
                'canonical'   => $base . '/ressources',
                'type'        => 'website',
                // Tant qu'aucun article n'est publié, la page n'est pas indexée.
                'robots'      => $publies->isEmpty() ? 'noindex,follow' : null,
            ]),
        ]);
    }

    public function show(string $slug)
    {
        $a = Ressources::trouverArticle($slug);
        if (! $a) {
            // Article publié depuis le back-office (les articles Markdown restent prioritaires).
            $publication = in_array($slug, Ressources::articles()->pluck('slug')->all(), true) ? null : Publications::trouver('article', $slug);
            abort_if(! $publication, 404);

            return Publications::vue($publication);
        }

        $nonPublie = ! $a['visible'];

        return view('ressources.show', [
            'a'    => $a,
            'axe'  => Ressources::axes()[$a['axe']] ?? null,
            'remplacant' => $a['remplace_par'] ? Ressources::articlesPublies()->firstWhere('slug', $a['remplace_par']) : null,
            'connexes'   => Ressources::articlesPublies()->where('axe', $a['axe'])->where('slug', '!=', $a['slug'])->take(3)->values(),
            'seo'  => array_filter([
                'title'          => $a['titre'],
                'description'    => Str::limit($a['resume'], 300),
                'canonical'      => $a['url'],
                'type'           => 'article',
                'image'          => $a['image'],
                'robots'         => $nonPublie ? 'noindex,follow' : null,
                'published_time' => $a['publie_le_iso'],
                'modified_time'  => $a['mis_a_jour_iso'],
            ]),
        ]);
    }

    public function expert(string $slug)
    {
        $e = Ressources::trouverExpert($slug);
        abort_if(! $e, 404);

        return view('ressources.expert', [
            'e'        => $e,
            'articles' => Ressources::articlesPublies()->filter(fn ($a) => $a['auteur'] === $slug || $a['relecteur'] === $slug)->values(),
            'seo'      => array_filter([
                'title'       => $e['nom'] . ', ' . $e['fonction'],
                'description' => Str::limit(trim(preg_replace('/\s+/', ' ', $e['biographie'])), 300),
                'canonical'   => Ressources::urlExpert($slug),
                'type'        => 'website',
                'image'       => Ressources::urlAbsolue($e['photo']),
            ]),
        ]);
    }
}
