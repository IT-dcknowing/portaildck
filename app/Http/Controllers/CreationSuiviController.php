<?php

namespace App\Http\Controllers;

use App\Models\DossierCreation;
use App\Models\DossierDocument;
use App\Services\CreationDossiers;
use App\Services\CreationEspaceClient;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace « Suivi de mon dossier » du parcours création (spécification §2) :
 * connexion par référence + code à 6 chiffres reçu par e-mail, sans mot de
 * passe ; session propre au dossier ; aucun script tiers sur ces pages.
 */
class CreationSuiviController extends Controller
{
    /** En-têtes des pages de suivi : jamais indexées ni mises en cache partagé. */
    private const ENTETES = ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store'];

    private const MESSAGE_CODE = "Si cette référence correspond à un dossier, un nouveau code vient d'être envoyé à l'adresse e-mail du dossier. Pensez à vérifier vos courriers indésirables.";

    public function __construct(private CreationEspaceClient $espace, private CreationDossiers $dossiers) {}

    /** /creation/suivi?ref=… : l'espace si la session est ouverte pour ce dossier, sinon la connexion. */
    public function index(Request $request): Response
    {
        $ref = $this->normaliserReference($request->query('ref'));
        $dossier = $this->espace->dossierEnSession($request, $ref);

        if (! $dossier) {
            return response()->view('creation.suivi.connexion', [
                'reference' => $ref,
                'seo' => $this->seo('Suivi de mon dossier de création | DC-KNOWING'),
            ])->withHeaders(self::ENTETES);
        }
        if (! $ref) {
            return redirect()->to(CreationDossiers::lienSuivi($dossier));
        }

        $dossier->load(['pieces', 'conseiller', 'paiements', 'documents']);

        return response()->view('creation.suivi.espace', [
            'dossier' => $dossier,
            'etapes' => CreationEspaceClient::etapes($dossier),
            'contact' => CreationEspaceClient::contact($dossier),
            'suggestion' => CreationEspaceClient::suggestionForme($dossier),
            'paiement' => $dossier->paiements->first(),
            'seo' => $this->seo('Dossier '.$dossier->reference.' | DC-KNOWING'),
        ])->withHeaders(self::ENTETES);
    }

    public function connexion(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reference' => 'required|string|max:30',
            'code' => 'required|string|max:12',
        ], [], ['reference' => 'référence', 'code' => 'code']);

        $ref = $this->normaliserReference($data['reference']);
        $dossier = $ref ? DossierCreation::where('reference', $ref)->first() : null;

        if (! $dossier || ! $this->dossiers->verifierCode($dossier, $data['code'])) {
            return redirect()->to($this->urlSuivi($ref))->withInput($request->only('reference'))
                ->with('error', 'Référence ou code incorrect, ou code expiré. Vérifiez votre saisie ou demandez un nouveau code.');
        }

        $this->espace->ouvrirSession($request, $dossier);
        $this->dossiers->evenement($dossier, 'connexion', 'client', null, 'Connexion du client à son espace de suivi.');

        return redirect()->to(CreationDossiers::lienSuivi($dossier));
    }

    /** « Recevoir un nouveau code » : réponse identique que la référence existe ou non. */
    public function code(Request $request): RedirectResponse
    {
        $data = $request->validate(['reference' => 'required|string|max:30'], [], ['reference' => 'référence']);
        $ref = $this->normaliserReference($data['reference']);

        if ($ref && RateLimiter::attempt('creation-code:'.$ref, 1, fn () => true, 120)) {
            $dossier = DossierCreation::where('reference', $ref)->first();
            if ($dossier && $dossier->statut !== 'annule') {
                $this->dossiers->envoyerCode($dossier);
            }
        }

        return redirect()->to($this->urlSuivi($ref))->withInput(['reference' => $ref])->with('success', self::MESSAGE_CODE);
    }

    public function deconnexion(Request $request): RedirectResponse
    {
        $this->espace->fermerSession($request);

        return redirect()->to(CreationDossiers::CHEMIN_SUIVI)->with('success', 'Vous êtes déconnecté de votre espace de suivi.');
    }

    // ── Actions dans l'espace (dossier de la session uniquement) ─────

    public function infos(Request $request): RedirectResponse
    {
        $dossier = $this->dossierOuEchec($request);
        $data = $request->validate([
            'nombre_associes' => 'required|integer|min:1|max:500',
            'activite' => 'required|string|min:3|max:2000',
            'local' => ['required', Rule::in(array_keys(CreationEspaceClient::LOCAUX))],
            'nom_souhaite' => 'required|string|max:150',
            'nom_variante_1' => 'required|string|max:150',
            'nom_variante_2' => 'required|string|max:150',
        ], [], [
            'nombre_associes' => "nombre d'associés", 'activite' => 'activité', 'local' => 'local',
            'nom_souhaite' => 'nom souhaité', 'nom_variante_1' => 'première variante', 'nom_variante_2' => 'deuxième variante',
        ]);
        $data['nombre_associes'] = (int) $data['nombre_associes'];

        $this->espace->enregistrerInfos($dossier, $data);

        return $this->retour($dossier, 'infos', 'Merci, vos informations sont enregistrées. Votre conseiller prépare votre devis.');
    }

    public function accepterDevis(Request $request): RedirectResponse
    {
        $dossier = $this->dossierOuEchec($request);

        return $this->tenter($dossier, 'devis', fn () => $this->espace->accepterDevis($dossier), 'Devis accepté. Vous pouvez maintenant régler le montant indiqué.');
    }

    public function paiementCabinet(Request $request): RedirectResponse
    {
        $dossier = $this->dossierOuEchec($request);

        return $this->tenter($dossier, 'paiement', fn () => $this->espace->choisirCabinet($dossier), 'C\'est noté : vous réglerez au cabinet. Prenez rendez-vous avec votre conseiller.');
    }

    public function paiementPreuve(Request $request): RedirectResponse
    {
        $dossier = $this->dossierOuEchec($request);
        $data = $request->validate([
            'mode' => ['required', Rule::in(['wave', 'orange_money'])],
            'preuve' => array_merge(['required'], CreationEspaceClient::regleFichier()),
            'transaction_id' => 'nullable|string|max:100',
        ], [
            'preuve.mimes' => 'La preuve doit être un fichier PDF, JPG ou PNG.',
            'preuve.mimetypes' => 'La preuve doit être un fichier PDF, JPG ou PNG.',
            'preuve.max' => 'La preuve ne doit pas dépasser 10 Mo.',
        ], ['mode' => 'moyen de paiement', 'preuve' => 'capture ou reçu', 'transaction_id' => 'identifiant de transaction']);

        return $this->tenter($dossier, 'paiement',
            fn () => $this->espace->deposerPreuve($dossier, $data['mode'], $request->file('preuve'), $data['transaction_id'] ?? null),
            'Paiement reçu, en cours de vérification. Votre conseiller vous confirme sa validation par e-mail.');
    }

    public function deposerPiece(Request $request, int $piece): RedirectResponse
    {
        $dossier = $this->dossierOuEchec($request);
        $p = $dossier->pieces()->whereKey($piece)->firstOrFail();
        $request->validate([
            'fichiers' => 'required|array|min:1|max:5',
            'fichiers.*' => CreationEspaceClient::regleFichier(),
        ], [
            'fichiers.*.mimes' => 'Chaque fichier doit être un PDF, un JPG ou un PNG.',
            'fichiers.*.mimetypes' => 'Chaque fichier doit être un PDF, un JPG ou un PNG.',
            'fichiers.*.max' => 'Chaque fichier doit faire 10 Mo au maximum.',
            'fichiers.max' => 'Cinq fichiers au maximum par envoi.',
        ], ['fichiers' => 'fichier', 'fichiers.*' => 'fichier']);

        return $this->tenter($dossier, 'pieces', fn () => $this->espace->deposerPiece($dossier, $p, $request->file('fichiers')),
            'Pièce reçue : « '.\Illuminate\Support\Str::limit($p->libelle, 80).' ». Votre conseiller la vérifie.');
    }

    /** Téléchargement d'un document final : seulement pour le dossier ouvert dans la session. */
    public function document(Request $request, int $document)
    {
        $dossier = $this->espace->dossierEnSession($request);
        abort_unless($dossier, 403);
        $doc = DossierDocument::where('dossier_id', $dossier->id)->whereKey($document)->firstOrFail();
        $disque = Storage::disk(config('creation.fichiers.disque', 'local'));
        abort_unless($disque->exists($doc->chemin), 404);
        $this->dossiers->evenement($dossier, 'document', 'client', null, 'Document téléchargé : '.($doc->libelle ?: $doc->nom).'.');

        return $disque->download($doc->chemin, $doc->nom, self::ENTETES);
    }

    // ── Outils ───────────────────────────────────────────────────────

    private function dossierOuEchec(Request $request): DossierCreation
    {
        $dossier = $this->espace->dossierEnSession($request);
        abort_unless($dossier, 403, 'Votre session a expiré : reconnectez-vous à votre espace de suivi.');

        return $dossier;
    }

    private function tenter(DossierCreation $dossier, string $ancre, callable $action, string $succes): RedirectResponse
    {
        try {
            $action();
        } catch (DomainException $e) {
            return $this->retour($dossier, $ancre, $e->getMessage(), 'error');
        }

        return $this->retour($dossier, $ancre, $succes);
    }

    private function retour(DossierCreation $dossier, string $ancre, string $message, string $type = 'success'): RedirectResponse
    {
        return redirect()->to(CreationDossiers::lienSuivi($dossier).'#'.$ancre)->with($type, $message);
    }

    private function normaliserReference(mixed $ref): ?string
    {
        $r = strtoupper(preg_replace('/\s+/', '', (string) $ref));

        return preg_match('/^[A-Z]{3}-\d{4}-\d{1,6}$/', $r) ? $r : null;
    }

    private function urlSuivi(?string $ref): string
    {
        return url(CreationDossiers::CHEMIN_SUIVI).($ref ? '?ref='.urlencode($ref) : '');
    }

    private function seo(string $titre): array
    {
        return [
            'title' => $titre,
            'description' => "Espace de suivi de votre dossier de création d'entreprise DC-KNOWING : avancement, pièces, devis, paiement et documents.",
            'robots' => 'noindex,nofollow',
            'canonical' => false,
        ];
    }
}
