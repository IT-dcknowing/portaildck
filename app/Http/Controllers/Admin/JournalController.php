<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\JournalActivite;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Module « Journal » : consultation des activités (administration, formulaires,
 * technique). Lecture seule : aucune route ne permet de modifier ou supprimer une entrée.
 */
class JournalController extends Controller
{
    public function index(Request $request)
    {
        $f = [];
        foreach (['q', 'du', 'au', 'categorie', 'action', 'resultat'] as $cle) {
            $v = $request->query($cle);
            $f[$cle] = is_string($v) ? trim($v) : null;
        }

        $requete = JournalActivite::query();

        if (filled($f['q'])) {
            $like = '%'.mb_substr($f['q'], 0, 100).'%';
            $requete->where(function ($w) use ($like) {
                foreach (['acteur', 'action', 'cible_libelle', 'cible_id', 'message'] as $col) {
                    $w->orWhere($col, 'like', $like);
                }
            });
        }
        if ($du = $this->date($f['du'])) {
            $requete->where('created_at', '>=', $du->startOfDay()->utc());
        }
        if ($au = $this->date($f['au'])) {
            $requete->where('created_at', '<=', $au->endOfDay()->utc());
        }
        if (filled($f['categorie']) && array_key_exists($f['categorie'], JournalActivite::CATEGORIES)) {
            $requete->where('categorie', $f['categorie']);
        }
        if (filled($f['action'])) {
            $requete->where('action', $f['action']);
        }
        if (filled($f['resultat']) && array_key_exists($f['resultat'], JournalActivite::RESULTATS)) {
            $requete->where('resultat', $f['resultat']);
        }

        return view('admin.journal.index', [
            'entrees' => $requete->orderByDesc('created_at')->orderByDesc('id')->paginate(50)->withQueryString(),
            'filtres' => $f,
            'categories' => JournalActivite::CATEGORIES,
            'resultats' => JournalActivite::RESULTATS,
            'actions' => JournalActivite::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    private function date(?string $valeur): ?Carbon
    {
        if (! $valeur || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $valeur, Demande::TZ);
        } catch (\Throwable) {
            return null;
        }
    }
}
