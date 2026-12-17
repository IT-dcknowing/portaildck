<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DossierCreation;
use App\Models\DossierDocument;
use App\Models\DossierPaiement;
use App\Models\DossierPiece;
use App\Models\User;
use App\Services\CreationBackOffice;
use App\Support\Journal;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Module « Dossiers de création » : liste filtrable, fiche du dossier et
 * traitement par le conseiller (devis, pièces, paiements, CEPICI, documents).
 * La logique est dans App\Services\CreationBackOffice.
 */
class CreationsController extends Controller
{
    public function __construct(private CreationBackOffice $bo) {}

    public function index(Request $request)
    {
        $filtres = [];
        foreach (['statut', 'conseiller', 'q', 'attente'] as $cle) {
            $v = $request->query($cle);
            $filtres[$cle] = is_string($v) ? trim($v) : null;
        }

        $requete = DossierCreation::query()->filtrer($filtres)
            ->with('conseiller')
            ->withMax('evenements as derniere_activite', 'created_at')
            ->withCount([
                'pieces as pieces_client' => fn ($q) => $q->where('par', 'client')->where('statut', '!=', 'non_concernee'),
                'pieces as pieces_validees' => fn ($q) => $q->where('par', 'client')->where('statut', 'validee'),
                'pieces as pieces_recues' => fn ($q) => $q->where('statut', 'recue'),
                'paiements as paiements_valides' => fn ($q) => $q->where('statut', 'valide'),
                'paiements as paiements_a_verifier' => fn ($q) => $q->where('statut', 'en_verification'),
            ]);
        if ($filtres['attente'] === 'pieces') {
            $requete->whereHas('pieces', fn ($q) => $q->where('statut', 'recue'))->whereNotIn('statut', CreationBackOffice::STATUTS_TERMINES);
        } elseif ($filtres['attente'] === 'en_cours') {
            $requete->whereNotIn('statut', CreationBackOffice::STATUTS_TERMINES);
        }

        $dossiers = $requete->latest('updated_at')->latest('id')->paginate(25)->withQueryString();

        return view('admin.creations.index', [
            'dossiers' => $dossiers,
            'filtres' => $filtres,
            'statuts' => config('creation.statuts', []),
            'compteurs' => DossierCreation::query()->select('statut', DB::raw('count(*) as n'))->groupBy('statut')->pluck('n', 'statut'),
            'conseillers' => $this->administrateurs(),
        ]);
    }

    public function show(DossierCreation $dossier)
    {
        $dossier->load(['pieces', 'paiements', 'documents', 'conseiller', 'evenements.user']);
        $traitePar = User::whereIn('id', $dossier->paiements->pluck('traite_par')->filter())->get()->keyBy('id');

        return view('admin.creations.show', [
            'dossier' => $dossier,
            'conseillers' => $this->administrateurs(),
            'traitePar' => $traitePar,
            'estPaye' => $dossier->estPaye(),
            'termine' => in_array($dossier->statut, CreationBackOffice::STATUTS_TERMINES, true),
            'derniereActivite' => $this->bo->dernierChangementStatut($dossier),
        ]);
    }

    public function conseiller(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate(['conseiller_id' => ['nullable', 'integer']]);
        $conseiller = $data['conseiller_id'] ? User::where('role', 'admin')->findOrFail($data['conseiller_id']) : null;

        return $this->agir($dossier, fn () => $this->bo->attribuerConseiller($dossier, $conseiller, $request->user()), 'Conseiller mis à jour.');
    }

    public function devis(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate([
            'devis_montant' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'acompte_montant' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'devis_detail' => ['nullable', 'string', 'max:5000'],
            'action' => ['required', 'in:enregistrer,publier'],
        ], [], ['devis_montant' => 'montant du devis', 'acompte_montant' => 'acompte']);
        $publier = $data['action'] === 'publier';

        return $this->agir($dossier, fn () => $this->bo->enregistrerDevis(
            $dossier, (int) $data['devis_montant'], isset($data['acompte_montant']) ? (int) $data['acompte_montant'] : null,
            $data['devis_detail'] ?? null, $publier, $request->user()
        ), $publier ? 'Devis publié : le client a reçu un e-mail.' : 'Devis enregistré (non publié).');
    }

    public function piece(Request $request, DossierCreation $dossier, DossierPiece $piece): RedirectResponse
    {
        $data = $request->validate([
            'statut' => ['required', 'in:validee,a_refaire,non_concernee,manquante,recue'],
            'commentaire' => ['nullable', 'string', 'max:2000', 'required_if:statut,a_refaire'],
        ], ['commentaire.required_if' => 'Le commentaire est obligatoire pour une pièce à refaire.']);

        return $this->agir($dossier, fn () => $this->bo->changerStatutPiece($dossier, $piece, $data['statut'], $data['commentaire'] ?? null, $request->user()),
            'Pièce « '.\Illuminate\Support\Str::limit($piece->libelle, 60).' » : '.config('creation.statuts_pieces.'.$data['statut']).'.', '#pieces');
    }

    public function pieceFichier(Request $request, DossierCreation $dossier, DossierPiece $piece): RedirectResponse
    {
        $request->validate(['fichier' => $this->regleFichier()]);

        return $this->agir($dossier, fn () => $this->bo->ajouterFichierPiece($dossier, $piece, $request->file('fichier'), $request->user()), 'Fichier ajouté à la pièce.', '#pieces');
    }

    public function telechargerPiece(Request $request, DossierCreation $dossier, DossierPiece $piece, int $index)
    {
        abort_unless((int) $piece->dossier_id === (int) $dossier->id, 404);
        $f = ($piece->fichiers ?? [])[$index] ?? null;
        abort_unless(is_array($f) && ! empty($f['chemin']), 404);
        Journal::admin('creation.fichier_consulte', ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference], 'succes', $piece->cle);

        return $this->servir($request, $f['chemin'], $f['nom'] ?? basename($f['chemin']));
    }

    public function preuve(Request $request, DossierCreation $dossier, DossierPaiement $paiement)
    {
        abort_unless((int) $paiement->dossier_id === (int) $dossier->id && $paiement->preuve_chemin, 404);
        Journal::admin('creation.preuve_consultee', ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference]);

        return $this->servir($request, $paiement->preuve_chemin, $paiement->preuve_nom ?: basename($paiement->preuve_chemin));
    }

    public function telechargerDocument(Request $request, DossierCreation $dossier, DossierDocument $document)
    {
        abort_unless((int) $document->dossier_id === (int) $dossier->id, 404);

        return $this->servir($request, $document->chemin, $document->nom);
    }

    public function validerPaiement(Request $request, DossierCreation $dossier, DossierPaiement $paiement): RedirectResponse
    {
        $data = $request->validate(['montant' => ['required', 'integer', 'min:1', 'max:1000000000']], [], ['montant' => 'montant confirmé']);

        return $this->agir($dossier, fn () => $this->bo->validerPaiement($dossier, $paiement, (int) $data['montant'], $request->user()),
            'Paiement validé : le dossier est payé et le reçu est parti par e-mail.', '#paiements');
    }

    public function refuserPaiement(Request $request, DossierCreation $dossier, DossierPaiement $paiement): RedirectResponse
    {
        $data = $request->validate(['motif' => ['required', 'string', 'max:1000']], ['motif.required' => 'Le motif du refus est obligatoire.']);

        return $this->agir($dossier, fn () => $this->bo->refuserPaiement($dossier, $paiement, $data['motif'], $request->user()),
            'Paiement refusé : le client a reçu le motif.', '#paiements');
    }

    public function encaissement(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate(['montant' => ['required', 'integer', 'min:1', 'max:1000000000']], [], ['montant' => 'montant encaissé']);

        return $this->agir($dossier, fn () => $this->bo->encaisserAuCabinet($dossier, (int) $data['montant'], $request->user()),
            'Encaissement enregistré : le dossier est payé et le reçu est parti par e-mail.', '#paiements');
    }

    public function actesSignes(Request $request, DossierCreation $dossier): RedirectResponse
    {
        return $this->agir($dossier, fn () => $this->bo->actesSignes($dossier, $request->user()), 'Dossier passé en « Actes signés ».', '#etapes');
    }

    public function cepici(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate(['cepici_numero' => ['required', 'string', 'max:60']], ['cepici_numero.required' => 'Le n° de dossier CEPICI est obligatoire.']);

        return $this->agir($dossier, fn () => $this->bo->deposerCepici($dossier, $data['cepici_numero'], $request->user()), 'Dossier déposé au CEPICI : le client est prévenu.', '#etapes');
    }

    public function document(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(config('creation.documents_finaux', [])))],
            'libelle' => ['nullable', 'string', 'max:150'],
            'fichier' => $this->regleFichier(),
        ]);

        return $this->agir($dossier, fn () => $this->bo->deposerDocument($dossier, $data['type'], $request->file('fichier'), $data['libelle'] ?? null, $request->user()),
            'Document déposé : il est disponible pour le client.', '#documents');
    }

    public function cloturer(Request $request, DossierCreation $dossier): RedirectResponse
    {
        return $this->agir($dossier, fn () => $this->bo->cloturer($dossier, $request->user()), 'Dossier clôturé.');
    }

    public function annuler(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate(['motif' => ['required', 'string', 'max:1000'], 'prevenir' => ['nullable', 'boolean']], ['motif.required' => "Le motif de l'annulation est obligatoire."]);

        return $this->agir($dossier, fn () => $this->bo->annuler($dossier, $data['motif'], $request->boolean('prevenir'), $request->user()), 'Dossier annulé.');
    }

    // ── Outils ───────────────────────────────────────────────────────

    /** Exécute une opération ; une transition refusée s'affiche comme message d'erreur. */
    private function agir(DossierCreation $dossier, Closure $operation, string $succes, string $ancre = ''): RedirectResponse
    {
        $url = route('admin.creations.show', $dossier).$ancre;
        try {
            $operation();
        } catch (DomainException $e) {
            Journal::admin('creation.refus', ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference], 'echec', $e->getMessage());

            return redirect()->to($url)->with('erreur', $e->getMessage());
        }

        return redirect()->to($url)->with('status', $succes);
    }

    private function regleFichier(): array
    {
        return ['required', 'file', 'mimes:'.implode(',', config('creation.fichiers.extensions', ['pdf', 'jpg', 'jpeg', 'png'])), 'max:'.(int) config('creation.fichiers.taille_max_ko', 10240)];
    }

    /** Fichier du stockage privé : affiché (PDF, image) ou téléchargé (?telecharger=1). */
    private function servir(Request $request, string $chemin, string $nom)
    {
        $disque = CreationBackOffice::disque();
        abort_unless($disque->exists($chemin), 404);
        $ext = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? 'application/octet-stream';
        $entetes = ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        if ($request->boolean('telecharger') || $mime === 'application/octet-stream') {
            return $disque->download($chemin, $nom, $entetes);
        }

        return $disque->response($chemin, $nom, $entetes);
    }

    private function administrateurs()
    {
        return User::where('role', 'admin')->orderBy('name')->orderBy('email')->get(['id', 'name', 'email']);
    }
}
