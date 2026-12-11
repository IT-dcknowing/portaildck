<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Support\Journal;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Module « Demandes » : liste, fiche détaillée et export des soumissions des
 * formulaires publics. Consultation seulement : ni suppression, ni suivi commercial.
 */
class DemandesController extends Controller
{
    private const FILTRES = ['q', 'du', 'au', 'type', 'offre', 'etat'];

    public function index(Request $request)
    {
        $filtres = $this->filtres($request);

        $demandes = Demande::query()
            ->filtrer($filtres)
            ->latest('created_at')->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.demandes.index', [
            'demandes' => $demandes,
            'filtres' => $filtres,
            'types' => Demande::types(),
            'offres' => Demande::query()->whereNotNull('offre_cle')
                ->selectRaw('offre_cle, MAX(offre_libelle) as libelle')
                ->groupBy('offre_cle')->orderBy('libelle')
                ->pluck('libelle', 'offre_cle'),
            'nonLues' => Demande::whereNull('lu_le')->count(),
        ]);
    }

    public function show(Request $request, Demande $demande)
    {
        $premiere = ! $demande->estLue();
        if ($premiere) {
            $demande->forceFill(['lu_le' => now(), 'lu_par' => $request->user()->getAuthIdentifier()])->save();
        }
        Journal::admin('demande.consultation', $demande, 'succes', $premiere ? 'Première consultation : marquée comme lue.' : null);

        return view('admin.demandes.show', [
            'demande' => $demande->load('lecteur'),
            'retour' => $this->urlRetour($request),
        ]);
    }

    public function nonLue(Request $request, Demande $demande)
    {
        $demande->forceFill(['lu_le' => null, 'lu_par' => null])->save();
        Journal::admin('demande.non_lue', $demande);

        return redirect()->to($this->urlRetour($request))
            ->with('status', 'La demande '.$demande->reference.' est marquée comme non lue.');
    }

    /** Export CSV (UTF-8 avec BOM, séparateur « ; ») respectant les filtres de la liste. */
    public function export(Request $request): StreamedResponse
    {
        $filtres = $this->filtres($request);
        $requete = Demande::query()->filtrer($filtres)->orderBy('created_at')->orderBy('id');
        $nombre = (clone $requete)->count();

        // Le texte recherché peut contenir un nom : seul le fait qu'une recherche était active est noté.
        Journal::admin('demandes.export', null, 'succes', $nombre.' demande(s) exportée(s).', [
            'filtres' => array_filter(collect($filtres)->except('q')->all(), fn ($v) => filled($v)),
            'recherche_texte' => filled($filtres['q']),
        ]);

        $nomFichier = 'demandes-'.now()->timezone(Demande::TZ)->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($requete) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Référence', 'Date et heure (Abidjan)', 'Formulaire', 'Offre (clé)', 'Offre ou prestation',
                'Nom', 'Entreprise', 'E-mail', 'Téléphone', 'État', 'Lue le',
                'Page d’envoi', 'Page d’arrivée', 'Site d’origine', 'utm_source', 'utm_medium', 'utm_campaign',
                'utm_term', 'utm_content', 'gclid', 'fbclid', 'Source', 'Réponses complètes (JSON)',
            ], ';');

            $requete->chunk(500, function ($lot) use ($out) {
                foreach ($lot as $d) {
                    fputcsv($out, array_map([self::class, 'cellule'], [
                        $d->reference,
                        $d->created_at?->timezone(Demande::TZ)->format('d/m/Y H:i:s'),
                        $d->libelleType(),
                        $d->offre_cle,
                        $d->offre_libelle,
                        $d->nom,
                        $d->entreprise,
                        $d->email,
                        $d->telephone,
                        $d->estLue() ? 'Lue' : 'Non lue',
                        $d->lu_le?->timezone(Demande::TZ)->format('d/m/Y H:i'),
                        $d->page_envoi,
                        $d->page_arrivee,
                        $d->referer,
                        $d->utm_source, $d->utm_medium, $d->utm_campaign, $d->utm_term, $d->utm_content,
                        $d->gclid, $d->fbclid,
                        $d->source === 'import' ? 'Import ('.$d->origine_table.')' : 'Formulaire',
                        json_encode($d->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ]), ';');
                }
            });
            fclose($out);
        }, $nomFichier, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Neutralise les formules dans Excel (cellule commençant par =, @, +texte, -texte). */
    public static function cellule(mixed $valeur): string
    {
        $valeur = (string) ($valeur ?? '');
        if ($valeur !== '' && (in_array($valeur[0], ['=', '@', "\t", "\r"], true) || preg_match('/^[+-][^\d\s]/', $valeur))) {
            return "'".$valeur;
        }

        return $valeur;
    }

    private function filtres(Request $request): array
    {
        $f = [];
        foreach (self::FILTRES as $cle) {
            $v = $request->query($cle);
            $f[$cle] = is_string($v) ? trim($v) : null;
        }

        return $f;
    }

    /** Retour à la liste avec ses filtres (uniquement une URL de la liste des demandes). */
    private function urlRetour(Request $request): string
    {
        $retour = (string) $request->input('retour', '');
        $base = route('admin.demandes.index');

        return str_starts_with($retour, $base) ? $retour : $base;
    }
}
