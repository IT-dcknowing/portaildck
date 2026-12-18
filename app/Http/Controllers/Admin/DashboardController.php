<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\JournalActivite;
use App\Support\Actualites;
use App\Support\Ressources;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Tableau de bord : chiffres réels du portail, dernières demandes et opérations. */
class DashboardController extends Controller
{
    public function index()
    {
        $articlesBase = $this->publications('article');
        $actualitesBase = $this->publications('actualite');
        $articlesFichiers = $this->compterSansErreur(fn () => Ressources::articlesPublies()->count());
        $actualitesFichiers = $this->compterSansErreur(fn () => Actualites::toutes()->count());

        $accesRapides = array_values(array_filter([
            ['admin.demandes.index', 'Consulter les demandes'],
            ['admin.creations.index', 'Demandes de formalisation'],
            ['admin.articles.create', 'Nouvel article'],
            ['admin.actualites.create', 'Nouvelle actualité'],
            ['admin.medias.index', 'Bibliothèque de médias'],
            ['admin.journal.index', 'Journal des activités'],
        ], fn ($a) => Route::has($a[0])));

        return view('admin.dashboard', [
            'kpi' => [
                'demandes' => Demande::count(),
                'recentes' => Demande::where('created_at', '>=', now()->subDays(7))->count(),
                'non_lues' => Demande::whereNull('lu_le')->count(),
                'articles' => $articlesBase + $articlesFichiers,
                'articles_base' => $articlesBase,
                'articles_fichiers' => $articlesFichiers,
                'actualites' => $actualitesBase + $actualitesFichiers,
                'actualites_base' => $actualitesBase,
                'actualites_fichiers' => $actualitesFichiers,
            ],
            'creations' => $this->creations(),
            'dernieresDemandes' => Demande::latest('created_at')->latest('id')->limit(8)->get(),
            'dernieresOperations' => JournalActivite::where('categorie', 'admin')->orderByDesc('created_at')->orderByDesc('id')->limit(8)->get(),
            'accesRapides' => $accesRapides,
        ]);
    }

    /** Demandes de formalisation suivies par e-mail (null si le module est absent). */
    private function creations(): ?array
    {
        if (! Route::has('admin.creations.index') || ! $this->compterSansErreur(fn () => Schema::hasTable('dossiers_creation'))) {
            return null;
        }
        $max = (int) config('creation.confirmation.tentatives_max', 5);

        return [
            'attente' => $this->compterSansErreur(fn () => DB::table('dossiers_creation')->where('statut', 'attente_reponse')->count()),
            'a_examiner' => $this->compterSansErreur(fn () => DB::table('dossiers_creation')->whereIn('statut', ['reponse_recue', 'documents_recus'])->count()),
            'non_rattaches' => $this->compterSansErreur(fn () => DB::table('emails_non_rattaches')->whereNull('traite_le')->count()),
            'echecs' => $this->compterSansErreur(fn () => DB::table('dossiers_creation')->whereNull('confirmation_envoyee_le')->where('confirmation_tentatives', '>', 0)->count()),
            'echecs_definitifs' => $this->compterSansErreur(fn () => DB::table('dossiers_creation')->whereNull('confirmation_envoyee_le')->where('confirmation_tentatives', '>=', $max)->count()),
        ];
    }

    /** Publications du back-office en ligne (table « publications », module Articles et Actualités). */
    private function publications(string $type): int
    {
        return $this->compterSansErreur(function () use ($type) {
            if (! Schema::hasTable('publications')) {
                return 0;
            }

            return DB::table('publications')
                ->where('type', $type)
                ->where('statut', 'publie')
                ->where('publie_le', '<=', now())
                ->count();
        });
    }

    private function compterSansErreur(callable $compte): int
    {
        try {
            return (int) $compte();
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }
}
