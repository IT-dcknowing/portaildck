<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\Journal;
use App\Support\Medias;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/** Back-office : bibliothèque de médias (import, texte alternatif, suppression). */
class MediasController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $medias = Media::query()
            ->when($q !== '', fn ($r) => $r->where(fn ($w) => $w->where('nom_origine', 'like', "%{$q}%")->orWhere('alt', 'like', "%{$q}%")->orWhere('fichier', 'like', "%{$q}%")))
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.medias.index', [
            'medias' => $medias,
            'q' => $q,
            'usages' => $medias->getCollection()->mapWithKeys(fn (Media $m) => [$m->id => $m->usages()]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $poidsMax = (int) config('publications.medias.poids_max_ko', 8192);
        $request->validate([
            'fichiers' => 'required|array|min:1|max:20',
            'fichiers.*' => 'required|file|max:'.$poidsMax,
            'alt' => 'nullable|string|max:500',
        ], [
            'fichiers.required' => 'Choisissez au moins une image.',
            'fichiers.*.max' => 'Image trop lourde : '.round($poidsMax / 1024).' Mo maximum.',
            'fichiers.*.uploaded' => 'Le fichier n\'a pas pu être reçu (trop lourd pour le serveur ?).',
        ]);

        $importees = 0;
        $erreurs = [];
        foreach ($request->file('fichiers', []) as $fichier) {
            $nom = mb_substr($fichier->getClientOriginalName(), 0, 120);
            try {
                $media = Medias::importer($fichier, $request->input('alt'));
                Journal::admin('media.import', $media, 'succes', null, ['poids' => $media->poids, 'largeur' => $media->largeur, 'hauteur' => $media->hauteur]);
                $importees++;
            } catch (\RuntimeException $e) {
                $erreurs[] = $nom.' : '.$e->getMessage();
                Journal::admin('media.import', ['type' => 'Media', 'libelle' => $nom], 'echec', $e->getMessage());
                Journal::technique('media.import', 'erreur', $e->getMessage(), ['fichier' => $nom]);
            } catch (Throwable $e) {
                report($e);
                $erreurs[] = $nom.' : import impossible.';
                Journal::admin('media.import', ['type' => 'Media', 'libelle' => $nom], 'erreur', class_basename($e));
                Journal::technique('media.import', 'erreur', class_basename($e).' : '.mb_substr($e->getMessage(), 0, 300), ['fichier' => $nom]);
            }
        }

        $redirection = redirect()->route('admin.medias.index');
        if ($importees) {
            $redirection->with('status', $importees > 1 ? "{$importees} images importées et optimisées (WebP)." : 'Image importée et optimisée (WebP).');
        }
        if ($erreurs) {
            $redirection->with('erreur', implode(' ', $erreurs));
        }

        return $redirection;
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate(['alt' => 'nullable|string|max:500']);
        $media->alt = isset($data['alt']) && trim($data['alt']) !== '' ? trim($data['alt']) : null;
        $media->save();
        Journal::admin('media.modification', $media, 'succes', 'Texte alternatif modifié');

        return redirect()->route('admin.medias.index', $request->only('page', 'q'))->with('status', 'Texte alternatif enregistré.');
    }

    public function destroy(Request $request, Media $media): RedirectResponse
    {
        $usages = $media->usages();
        $bloquants = $usages->where('bloquant', true);
        if ($bloquants->isNotEmpty()) {
            $liste = $bloquants->map(fn ($u) => '« '.$u['publication']->titre.' » ('.$u['usage'].')')->implode(', ');
            Journal::admin('media.suppression', $media, 'echec', 'Image utilisée par une page publiée ou programmée : '.$liste);

            return back()->with('erreur', 'Suppression refusée : cette image est utilisée par une page publiée ou programmée : '.$liste.'. Retirez-la de ces pages d\'abord.');
        }

        try {
            $media->delete(); // image principale des brouillons : retirée (clé étrangère)
            Medias::supprimerFichier($media);
        } catch (Throwable $e) {
            report($e);
            Journal::admin('media.suppression', $media, 'erreur', class_basename($e));

            return back()->with('erreur', 'La suppression a échoué. Réessayez.');
        }
        Journal::admin('media.suppression', $media, 'succes', null, ['brouillons_concernes' => $usages->count()]);

        return redirect()->route('admin.medias.index', $request->only('page', 'q'))->with('status', 'Image supprimée.');
    }
}
