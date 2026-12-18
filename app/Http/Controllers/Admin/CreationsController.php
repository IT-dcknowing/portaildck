<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DossierCreation;
use App\Models\DossierMessage;
use App\Models\EmailNonRattache;
use App\Models\User;
use App\Services\CreationDossiers;
use App\Services\ReponsesEntrantes;
use App\Support\Journal;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Demandes de formalisation suivies par e-mail : liste, fiche (demande, e-mails
 * échangés, pièces jointes, statut, conseiller, pièces manquantes, historique)
 * et e-mails non rattachés. Logique : App\Services\CreationDossiers et ReponsesEntrantes.
 */
class CreationsController extends Controller
{
    public function __construct(private CreationDossiers $dossiers) {}

    public function index(Request $request)
    {
        $filtres = [];
        foreach (['statut', 'conseiller', 'q', 'vue'] as $cle) {
            $v = $request->query($cle);
            $filtres[$cle] = is_string($v) ? trim($v) : null;
        }

        $dossiers = DossierCreation::query()->filtrer($filtres)
            ->with('conseiller')
            ->withCount(['messages as non_lues' => fn ($q) => $q->where('sens', 'entrant')->whereNull('lu_le')])
            ->latest('updated_at')->latest('id')->paginate(25)->withQueryString();

        return view('admin.creations.index', [
            'dossiers' => $dossiers,
            'filtres' => $filtres,
            'statuts' => config('creation.statuts', []),
            'compteurs' => DossierCreation::query()->select('statut', DB::raw('count(*) as n'))->groupBy('statut')->pluck('n', 'statut'),
            'conseillers' => $this->administrateurs(),
            'nonRattaches' => EmailNonRattache::aTraiter()->count(),
        ]);
    }

    public function show(DossierCreation $dossier)
    {
        $dossier->load(['messages.user', 'conseiller', 'evenements.user']);
        $nonLus = $dossier->messages->filter(fn ($m) => $m->estEntrant() && ! $m->lu_le)->pluck('id')->all();
        if ($nonLus) {
            DossierMessage::whereIn('id', $nonLus)->update(['lu_le' => now()]);
            Journal::admin('creation.consultation', $this->cible($dossier), 'succes', count($nonLus).' réponse(s) lue(s)');
        }

        return view('admin.creations.show', [
            'dossier' => $dossier,
            'nonLus' => $nonLus,
            'conseillers' => $this->administrateurs(),
            'pieces' => CreationDossiers::piecesPour($dossier->forme, 'client'),
            'statutsManuels' => array_intersect_key(config('creation.statuts', []), array_flip(config('creation.statuts_manuels', []))),
            'demandeUrl' => $dossier->demande_id && \Illuminate\Support\Facades\Route::has('admin.demandes.show') ? route('admin.demandes.show', $dossier->demande_id) : null,
        ]);
    }

    public function statut(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate([
            'statut' => ['required', Rule::in(config('creation.statuts_manuels', []))],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['statut' => 'statut']);
        $note = trim((string) ($data['note'] ?? ''));

        return $this->agir($dossier, fn () => $this->dossiers->changerStatut($dossier, $data['statut'], 'conseiller', $request->user(),
            config('creation.statuts.'.$data['statut']).($note !== '' ? ' : '.$note : '')), 'Statut mis à jour.');
    }

    public function conseiller(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate(['conseiller_id' => ['nullable', 'integer']]);
        $conseiller = $data['conseiller_id'] ? User::where('role', 'admin')->findOrFail($data['conseiller_id']) : null;

        return $this->agir($dossier, fn () => $this->dossiers->attribuerConseiller($dossier, $conseiller, $request->user()), 'Conseiller mis à jour.');
    }

    public function piecesRecues(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate(['recues' => ['nullable', 'array'], 'recues.*' => ['string', 'max:60']]);

        return $this->agir($dossier, fn () => $this->dossiers->cocherPieces($dossier, $data['recues'] ?? [], $request->user()), 'Documents reçus enregistrés.', '#documents');
    }

    public function piecesManquantes(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $data = $request->validate([
            'manquantes' => ['nullable', 'array'], 'manquantes.*' => ['string', 'max:60'],
            'autre' => ['nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:3000'],
        ], [], ['message' => 'message']);
        $pieces = collect(CreationDossiers::piecesPour($dossier->forme, 'client'))->keyBy('cle');
        $libelles = collect($data['manquantes'] ?? [])->filter(fn ($c) => $pieces->has($c))
            ->map(fn ($c) => $pieces[$c]['libelle'].(! empty($pieces[$c]['si']) ? ' ('.$pieces[$c]['si'].')' : ''))->values()->all();
        if (filled($data['autre'] ?? null)) {
            $libelles[] = trim($data['autre']);
        }

        return $this->agir($dossier, fn () => $this->dossiers->demanderPieces($dossier, $libelles, $data['message'] ?? null, $request->user()),
            'Demande envoyée au prospect : le dossier est en attente de sa réponse.', '#fil');
    }

    public function renvoyerConfirmation(Request $request, DossierCreation $dossier): RedirectResponse
    {
        $resultat = $this->dossiers->envoyerConfirmation($dossier->id, $request->user(), renvoi: true);

        return match ($resultat) {
            true => redirect()->to(route('admin.creations.show', $dossier).'#confirmation')->with('status', 'Email de confirmation envoyé au prospect.'),
            false => redirect()->to(route('admin.creations.show', $dossier).'#confirmation')->with('erreur', "L'envoi a échoué : voir l'erreur dans le cadre « Email de confirmation »."),
            default => redirect()->to(route('admin.creations.show', $dossier).'#confirmation')->with('erreur', 'Un envoi est déjà en cours pour ce dossier. Réessayez dans quelques minutes.'),
        };
    }

    /** Pièce jointe d'un e-mail du dossier (stockage privé). */
    public function piece(Request $request, DossierCreation $dossier, DossierMessage $message, int $index)
    {
        abort_unless((int) $message->dossier_id === (int) $dossier->id, 404);
        $pj = ($message->pieces_jointes ?? [])[$index] ?? null;
        abort_unless(is_array($pj) && ! empty($pj['chemin']), 404);
        Journal::admin('creation.piece_consultee', $this->cible($dossier));

        return $this->servir($request, $pj['chemin'], $pj['nom'] ?? basename($pj['chemin']));
    }

    // ── E-mails non rattachés ────────────────────────────────────────

    public function emails(Request $request)
    {
        $tous = $request->query('vue') === 'tous';
        $emails = EmailNonRattache::query()->with('dossier')
            ->when(! $tous, fn ($q) => $q->aTraiter())
            ->latest('date_message')->latest('id')->paginate(20)->withQueryString();

        return view('admin.creations.emails', [
            'emails' => $emails,
            'tous' => $tous,
            'aTraiter' => EmailNonRattache::aTraiter()->count(),
        ]);
    }

    public function rattacher(Request $request, EmailNonRattache $email, ReponsesEntrantes $reponses): RedirectResponse
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:30']], ['reference.required' => 'Indiquez la référence du dossier (CRE-AAAA-NNNNN).']);
        $dossier = DossierCreation::where('reference', Str::upper(trim($data['reference'])))->first();
        if (! $dossier) {
            return back()->withErrors(['reference' => 'Aucun dossier ne porte la référence '.Str::upper(trim($data['reference'])).'.'])->withInput();
        }
        try {
            $reponses->rattacher($email, $dossier, $request->user());
        } catch (DomainException $e) {
            return back()->with('erreur', $e->getMessage());
        }

        return redirect()->to(route('admin.creations.show', $dossier).'#fil')->with('status', 'E-mail rattaché au dossier '.$dossier->reference.'.');
    }

    public function ecarter(Request $request, EmailNonRattache $email): RedirectResponse
    {
        if (! $email->traite_le) {
            $email->forceFill(['traite_par' => $request->user()->id, 'traite_le' => now()])->save();
            Journal::admin('creation.email_ecarte', ['type' => 'EmailNonRattache', 'id' => $email->id, 'libelle' => 'E-mail #'.$email->id]);
        }

        return back()->with('status', 'E-mail écarté (il reste consultable dans « Tous »).');
    }

    public function pieceNonRattachee(Request $request, EmailNonRattache $email, int $index)
    {
        $pj = ($email->pieces_jointes ?? [])[$index] ?? null;
        abort_unless(is_array($pj) && ! empty($pj['chemin']), 404);
        Journal::admin('creation.piece_consultee', ['type' => 'EmailNonRattache', 'id' => $email->id, 'libelle' => 'E-mail #'.$email->id]);

        return $this->servir($request, $pj['chemin'], $pj['nom'] ?? basename($pj['chemin']));
    }

    // ── Outils ───────────────────────────────────────────────────────

    /** Exécute une opération ; une opération refusée s'affiche comme message d'erreur. */
    private function agir(DossierCreation $dossier, Closure $operation, string $succes, string $ancre = ''): RedirectResponse
    {
        $url = route('admin.creations.show', $dossier).$ancre;
        try {
            $operation();
        } catch (DomainException $e) {
            Journal::admin('creation.refus', $this->cible($dossier), 'echec', $e->getMessage());

            return redirect()->to($url)->with('erreur', $e->getMessage());
        }

        return redirect()->to($url)->with('status', $succes);
    }

    /** Fichier du stockage privé : affiché (PDF, image) ou téléchargé (?telecharger=1 et autres types). */
    private function servir(Request $request, string $chemin, string $nom)
    {
        $disque = ReponsesEntrantes::disque();
        abort_unless($disque->exists($chemin), 404);
        $ext = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? 'application/octet-stream';
        $entetes = ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        if ($request->boolean('telecharger') || $mime === 'application/octet-stream') {
            return $disque->download($chemin, $nom, $entetes);
        }

        return $disque->response($chemin, $nom, $entetes);
    }

    private function cible(DossierCreation $dossier): array
    {
        return ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference];
    }

    private function administrateurs()
    {
        return User::where('role', 'admin')->orderBy('name')->orderBy('email')->get(['id', 'name', 'email']);
    }
}
