<?php

namespace App\Http\Controllers;

use App\Mail\RepriseAdhesionCgaMail;
use App\Models\AdhesionRequest;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Ticket;
use App\Services\AdhesionCga;
use App\Support\Tarifs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Adhésion en ligne au CGA (document du 9 décembre 2026, parties 2 et 3.1).
 *
 * - /cga/inscription : formulaire en 5 étapes ; chaque étape est enregistrée
 *   (statut « Brouillon ») et validée côté serveur ; lien de reprise par e-mail.
 * - Validation finale : tout est revalidé, puis le ticket est émis.
 * - Ticket, PDF et pièces : uniquement par liens signés, jamais indexés.
 */
class AdhesionCgaController extends Controller
{
    private const SESSION = 'cga_adhesion';

    private const NOINDEX = ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store'];

    public function __construct(private AdhesionCga $service)
    {
    }

    // ── Pages ────────────────────────────────────────────────────────────

    public function formulaire(Request $request)
    {
        $demande = $this->brouillon($request);
        if ($demande && ! $this->modifiable($demande) && $demande->ticket) {
            return redirect()->to($demande->ticket->lien());
        }

        return response()->view('cga.inscription', [
            'd' => $demande ?? new AdhesionRequest(),
            'etat' => $demande ? $this->etat($demande) : null,
            'cga' => Tarifs::parametresCga(),
            'frais' => Tarifs::fraisHorsHonoraires(),
            'seo' => ['robots' => 'noindex,nofollow'],
        ])->withHeaders(self::NOINDEX);
    }

    /** Lien de reprise reçu par e-mail (URL signée) : rattache le brouillon à la session. */
    public function reprise(Request $request, AdhesionRequest $adhesion)
    {
        $request->session()->put(self::SESSION, $adhesion->uuid);
        AuditLog::noter($adhesion, 'reprise_ouverte', 'demandeur');

        if (! $this->modifiable($adhesion) && $adhesion->ticket) {
            return redirect()->to($adhesion->ticket->lien());
        }

        return redirect()->route('cga.inscription')->withHeaders(self::NOINDEX);
    }

    /** Recommencer une demande vierge (le brouillon reste accessible par son lien). */
    public function nouvelle(Request $request)
    {
        $request->session()->forget(self::SESSION);

        return redirect()->route('cga.inscription');
    }

    public function ticket(Request $request, Ticket $ticket)
    {
        $ticket->load('adhesion.documents');
        $minutes = (int) config('dck.cga.lien_pieces_minutes', 60);

        return response()->view('cga.ticket', $this->service->donneesTicket($ticket) + [
            'pieces' => $ticket->adhesion->documents->map(fn (Document $doc) => [
                'libelle' => $doc->libelle(), 'nom' => $doc->nom_original, 'taille' => $doc->tailleLisible(), 'lien' => $doc->lienSigne($minutes),
            ]),
            'lienPdf' => $ticket->lienPdf(),
            'vientDEtreEmis' => (bool) $request->session()->get('cga_ticket_emis'),
            'seo' => ['robots' => 'noindex,nofollow', 'canonical' => false, 'title' => 'Ticket ' . $ticket->reference . ' | DC-KNOWING'],
        ])->withHeaders(self::NOINDEX);
    }

    public function ticketPdf(Ticket $ticket)
    {
        return response($this->service->pdf($ticket), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $ticket->reference . '.pdf"',
        ] + self::NOINDEX);
    }

    /** Pièce téléversée : servie seulement par lien signé à durée limitée. */
    public function piece(Document $document)
    {
        abort_unless(Storage::disk($document->disk)->exists($document->chemin), 404);

        return Storage::disk($document->disk)->response($document->chemin, $document->nom_original, [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
        ] + self::NOINDEX);
    }

    // ── Enregistrement étape par étape (brouillon) ──────────────────────

    public function etape(Request $request, int $etape): JsonResponse
    {
        abort_unless(in_array($etape, [1, 2, 3, 4], true), 404);

        $demande = $this->brouillon($request);
        if ($demande && ! $this->modifiable($demande)) {
            return response()->json([
                'message' => 'Cette demande a déjà donné lieu à un ticket.',
                'redirect' => $demande->ticket?->lien(),
            ], 409);
        }
        if (! $demande && $etape > 1) {
            return response()->json([
                'message' => 'Votre session a expiré. Reprenez à l\'étape 1 ou utilisez le lien de reprise reçu par e-mail.',
                'etape' => 1,
            ], 409);
        }

        $this->normaliserMontants($request);
        $request->validate($this->regles($etape), $this->messages(), $this->attributs());

        $creation = ! $demande;
        $demande ??= new AdhesionRequest(['statut' => 'brouillon', 'ip' => $request->ip()]);

        if ($etape <= 3) {
            $demande->fill($request->only(AdhesionRequest::CHAMPS[$etape]));
        }
        $demande->etape = max((int) $demande->etape, $etape + 1);
        $demande->save();
        $request->session()->put(self::SESSION, $demande->uuid);
        AuditLog::noter($demande, $creation ? 'brouillon_cree' : 'etape_enregistree', 'demandeur', ['etape' => $etape]);

        if ($etape === 1) {
            $this->signalerDoublon($demande);
            $this->envoyerLienReprise($demande);
        }
        if ($etape === 2) {
            $this->appliquerEligibilite($demande);
        }
        if ($etape === 4) {
            foreach (array_keys(Document::TYPES) as $type) {
                if ($fichier = $request->file("pieces.{$type}")) {
                    $this->service->stockerPiece($demande, $type, $fichier);
                }
            }
            $manquantes = $demande->piecesManquantes();
            if ($manquantes) {
                return response()->json([
                    'message' => 'Des pièces obligatoires manquent.',
                    'errors' => $this->erreursPieces($manquantes),
                ] + $this->etat($demande), 422);
            }
        }

        return response()->json($this->etat($demande->fresh()));
    }

    // ── Validation finale et émission du ticket ─────────────────────────

    public function valider(Request $request)
    {
        $demande = $this->brouillon($request);
        if ($demande && ! $this->modifiable($demande)) {
            return $demande->ticket ? redirect()->to($demande->ticket->lien()) : redirect()->route('cga.inscription');
        }

        $this->normaliserMontants($request);
        $champs = array_merge(...array_values(AdhesionRequest::CHAMPS));
        $donnees = [];
        foreach ($champs as $champ) {
            $valeur = $request->exists($champ) ? $request->input($champ) : $demande?->getAttribute($champ);
            $donnees[$champ] = $valeur instanceof \DateTimeInterface ? $valeur->format('Y-m-d') : $valeur;
        }
        $donnees += $request->only(['accepte_contrat', 'accepte_frais', 'consentement_donnees']);
        $donnees['pieces'] = $request->file('pieces', []);

        $regles = $this->regles(1) + $this->regles(2) + $this->regles(3) + $this->regles(4) + $this->regles(5);
        $validator = Validator::make($donnees, $regles, $this->messages(), $this->attributs());
        if ($validator->fails()) {
            return $this->retourFormulaire($request)->withErrors($validator);
        }

        $creation = ! $demande;
        $demande ??= new AdhesionRequest(['statut' => 'brouillon', 'ip' => $request->ip()]);
        $demande->fill(collect($donnees)->only($champs)->all());
        $demande->etape = 5;
        $demande->save();
        $request->session()->put(self::SESSION, $demande->uuid);
        if ($creation) {
            AuditLog::noter($demande, 'brouillon_cree', 'demandeur', ['etape' => 5]);
        }

        foreach ($donnees['pieces'] as $type => $fichier) {
            if ($fichier && array_key_exists($type, Document::TYPES)) {
                $this->service->stockerPiece($demande, $type, $fichier);
            }
        }
        if ($manquantes = $demande->piecesManquantes()) {
            return $this->retourFormulaire($request)->withErrors($this->erreursPieces($manquantes));
        }

        if (! $this->appliquerEligibilite($demande)) {
            return redirect()->route('cga.inscription')->with('error', $this->messageIneligible());
        }
        $this->signalerDoublon($demande);

        $maintenant = now();
        $demande->forceFill([
            'accepte_contrat_at' => $maintenant,
            'accepte_frais_at' => $maintenant,
            'consentement_donnees_at' => $maintenant,
        ])->save();
        AuditLog::noter($demande, 'acceptations', 'demandeur', ['contrat_et_presentation' => true, 'frais_hors_honoraires' => true, 'donnees_personnelles' => true]);

        try {
            $ticket = $this->service->emettreTicket($demande);
        } catch (Throwable $e) {
            Log::error('[Adhésion CGA] Émission du ticket impossible : ' . $e->getMessage(), ['demande' => $demande->uuid]);

            return $this->retourFormulaire($request)->with('error', "Votre ticket n'a pas pu être émis. Votre demande est enregistrée : réessayez dans quelques minutes ou appelez le centre au " . config('dck.contact_phone') . '.');
        }

        $request->session()->forget(self::SESSION);
        $request->session()->flash('cga_ticket_emis', true);

        return redirect()->to($ticket->lien());
    }

    // ── Outils ───────────────────────────────────────────────────────────

    private function brouillon(Request $request): ?AdhesionRequest
    {
        $uuid = $request->session()->get(self::SESSION);

        return $uuid ? AdhesionRequest::where('uuid', $uuid)->first() : null;
    }

    private function modifiable(AdhesionRequest $demande): bool
    {
        return in_array($demande->statut, ['brouillon', 'refuse'], true);
    }

    private function retourFormulaire(Request $request)
    {
        return redirect()->route('cga.inscription')->withInput($request->except(['pieces', '_token']));
    }

    /** Montants : chiffres uniquement ; on retire seulement les séparateurs (espaces, points). */
    private function normaliserMontants(Request $request): void
    {
        foreach (['capital', 'chiffre_affaires'] as $champ) {
            if (is_string($request->input($champ))) {
                $request->merge([$champ => preg_replace('/[\s\x{00A0}\x{202F}.]+/u', '', $request->input($champ))]);
            }
        }
    }

    private function regles(int $etape): array
    {
        $telephone = ['regex:/^\+?[0-9][0-9 ().-]{7,24}$/'];
        $piece = ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png'];

        return match ($etape) {
            1 => [
                'raison_sociale' => ['required', 'string', 'max:255'],
                'sigle' => ['nullable', 'string', 'max:100'],
                'forme_juridique' => ['required', Rule::in(array_keys(AdhesionRequest::FORMES))],
                'capital' => ['required', 'regex:/^\d{1,15}$/'],
                'rccm' => ['required', 'string', 'max:100'],
                'ncc' => ['required', 'string', 'max:50'],
                'siege_commune' => ['required', 'string', 'max:100'],
                'siege_section' => ['nullable', 'string', 'max:50'],
                'siege_parcelle' => ['nullable', 'string', 'max:50'],
                'telephone' => array_merge(['required', 'string', 'max:30'], $telephone),
                'email' => ['required', 'email', 'max:255'],
            ],
            2 => [
                'activites' => ['required', 'string', 'max:2000'],
                'code_activite' => ['nullable', 'string', 'max:50'],
                'date_debut_activite' => ['required', 'date', 'after:1900-01-01', 'before:' . now()->addYears(2)->toDateString()],
                'chiffre_affaires' => ['required', 'regex:/^\d{1,15}$/'],
                'regime' => ['required', Rule::in(array_keys(AdhesionRequest::REGIMES))],
                'cdi' => ['required', 'string', 'max:150'],
                'exercice_comptable' => ['required', Rule::in(array_keys(AdhesionRequest::EXERCICES))],
            ],
            3 => [
                'signataire_nom' => ['required', 'string', 'max:255'],
                'signataire_qualite' => ['required', 'string', 'max:100'],
                'signataire_telephone' => array_merge(['nullable', 'string', 'max:30'], $telephone),
                'signataire_email' => ['nullable', 'email', 'max:255'],
                'nb_salaries' => ['nullable', 'integer', 'min:0', 'max:100000'],
                'cnps_immatricule' => ['nullable', Rule::in(array_keys(AdhesionRequest::CNPS))],
                'cnps_numero' => ['nullable', 'string', 'max:50'],
            ],
            4 => collect(array_keys(Document::TYPES))->mapWithKeys(fn ($t) => ["pieces.{$t}" => $piece])->all(),
            5 => [
                'accepte_contrat' => ['accepted'],
                'accepte_frais' => ['accepted'],
                'consentement_donnees' => ['accepted'],
            ],
        };
    }

    private function messages(): array
    {
        return [
            'capital.regex' => 'Le capital social doit être saisi en chiffres uniquement (exemple : 1 000 000).',
            'chiffre_affaires.regex' => "Le chiffre d'affaires doit être saisi en chiffres uniquement (exemple : 30 000 000).",
            'telephone.regex' => 'Le numéro de téléphone doit contenir uniquement des chiffres (et éventuellement +, espaces ou tirets).',
            'signataire_telephone.regex' => 'Le numéro de téléphone doit contenir uniquement des chiffres (et éventuellement +, espaces ou tirets).',
            'pieces.*.max' => 'Chaque pièce doit peser 5 Mo au maximum.',
            'pieces.*.mimes' => 'Chaque pièce doit être un fichier PDF, JPG ou PNG.',
            'pieces.*.mimetypes' => 'Chaque pièce doit être un fichier PDF, JPG ou PNG.',
            'pieces.*.uploaded' => 'La pièce n\'a pas pu être reçue : elle doit peser 5 Mo au maximum.',
            'accepte_contrat.accepted' => "Merci d'accepter le contrat d'adhésion et la présentation du centre.",
            'accepte_frais.accepted' => 'Merci de confirmer avoir pris connaissance des frais hors honoraires.',
            'consentement_donnees.accepted' => 'Merci de donner votre accord au traitement de vos données.',
        ];
    }

    private function attributs(): array
    {
        return [
            'raison_sociale' => 'raison sociale', 'sigle' => 'sigle', 'forme_juridique' => 'forme juridique', 'capital' => 'capital social',
            'rccm' => 'RCCM', 'ncc' => 'compte contribuable (NCC)', 'siege_commune' => 'commune du siège', 'siege_section' => 'section',
            'siege_parcelle' => 'parcelle', 'telephone' => 'téléphone', 'email' => 'e-mail',
            'activites' => 'principales activités', 'code_activite' => 'code activité', 'date_debut_activite' => "date de début d'activité",
            'chiffre_affaires' => "chiffre d'affaires", 'regime' => "régime d'imposition", 'cdi' => 'CDI de rattachement',
            'exercice_comptable' => 'exercice comptable',
            'signataire_nom' => 'nom et prénoms du signataire', 'signataire_qualite' => 'qualité du signataire',
            'signataire_telephone' => 'téléphone du signataire', 'signataire_email' => 'e-mail du signataire',
            'nb_salaries' => 'nombre de salariés', 'cnps_immatricule' => 'immatriculation CNPS', 'cnps_numero' => 'numéro CNPS',
        ] + collect(Document::TYPES)->mapWithKeys(fn ($l, $t) => ["pieces.{$t}" => mb_strtolower($l)])->all();
    }

    private function erreursPieces(array $types): array
    {
        return collect($types)->mapWithKeys(fn ($t) => [
            "pieces.{$t}" => ['La pièce « ' . Document::TYPES[$t] . ' » est obligatoire.'],
        ])->all();
    }

    private function messageIneligible(): string
    {
        return 'Votre entreprise relève du cabinet d\'expertise : le CGA est réservé aux entreprises dont le chiffre d\'affaires ne dépasse pas '
            . Tarifs::fcfa((int) Tarifs::get('cga.plafond_eligibilite_ca')) . '. Consultez les offres du cabinet.';
    }

    /** Applique le plafond du CGA : au-delà, statut « Refusé (hors éligibilité) ». Vrai si éligible. */
    private function appliquerEligibilite(AdhesionRequest $demande): bool
    {
        $eligible = Tarifs::calculCga((int) $demande->chiffre_affaires)['eligible'];

        if (! $eligible && $demande->statut !== 'refuse') {
            $demande->forceFill(['statut' => 'refuse', 'motif_refus' => 'Chiffre d\'affaires supérieur au plafond du CGA'])->save();
            AuditLog::noter($demande, 'refus_eligibilite', 'systeme', ['chiffre_affaires' => $demande->chiffre_affaires]);
        } elseif ($eligible && $demande->statut === 'refuse') {
            $demande->forceFill(['statut' => 'brouillon', 'motif_refus' => null])->save();
            AuditLog::noter($demande, 'eligibilite_retablie', 'demandeur', ['chiffre_affaires' => $demande->chiffre_affaires]);
        }

        return $eligible;
    }

    private function signalerDoublon(AdhesionRequest $demande): void
    {
        $doublon = $demande->doublons()->exists();
        if ($doublon !== $demande->doublon_signale) {
            $demande->forceFill(['doublon_signale' => $doublon])->save();
            if ($doublon) {
                AuditLog::noter($demande, 'doublon_signale', 'systeme', ['ncc' => $demande->ncc, 'rccm' => $demande->rccm]);
            }
        }
    }

    private function envoyerLienReprise(AdhesionRequest $demande): void
    {
        if ($demande->reprise_envoyee_at || ! $demande->email) {
            return;
        }
        try {
            Mail::to($demande->email)->send(new RepriseAdhesionCgaMail($demande));
            $demande->forceFill(['reprise_envoyee_at' => now()])->save();
            AuditLog::noter($demande, 'lien_reprise_envoye', 'systeme');
        } catch (Throwable $e) {
            Log::error('[Adhésion CGA] Lien de reprise non envoyé : ' . $e->getMessage(), ['demande' => $demande->uuid]);
        }
    }

    /** État renvoyé au formulaire après chaque étape (aucune donnée d'une autre demande). */
    private function etat(AdhesionRequest $demande): array
    {
        $calcul = $demande->chiffre_affaires !== null ? Tarifs::calculCga((int) $demande->chiffre_affaires) : null;

        return [
            'ok' => true,
            'etape' => (int) $demande->etape,
            'statut' => $demande->statut,
            'calcul' => $calcul,
            'eligible' => $calcul ? $calcul['eligible'] : true,
            'message_ineligible' => $calcul && ! $calcul['eligible'] ? 'Votre entreprise relève du cabinet d\'expertise' : null,
            'doublon' => (bool) $demande->doublon_signale,
            'reprise_envoyee' => (bool) $demande->reprise_envoyee_at,
            'documents' => $demande->documents()->get()->map(fn (Document $doc) => [
                'type' => $doc->type, 'libelle' => $doc->libelle(), 'nom' => $doc->nom_original, 'taille' => $doc->tailleLisible(),
            ])->values(),
            'obligatoires' => $demande->piecesObligatoires(),
        ];
    }
}
