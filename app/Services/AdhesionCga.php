<?php

namespace App\Services;

use App\Mail\TicketCgaMail;
use App\Models\AdhesionRequest;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Ticket;
use App\Support\Tarifs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Adhésion en ligne au CGA : pièces, numérotation, émission du ticket (§2 et §3.1).
 */
class AdhesionCga
{
    public const DISK = 'local'; // storage/app/private : jamais servi directement

    public const TZ = 'Africa/Abidjan';

    public function __construct(private FormSubmission $forms)
    {
    }

    /** Range une pièce hors du dossier public et remplace la précédente du même type. */
    public function stockerPiece(AdhesionRequest $demande, string $type, UploadedFile $fichier): Document
    {
        $ext = strtolower($fichier->guessExtension() ?: $fichier->getClientOriginalExtension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $chemin = $fichier->storeAs('adhesions-cga/' . $demande->uuid, $type . '-' . Str::random(16) . '.' . $ext, self::DISK);

        foreach ($demande->documents()->where('type', $type)->get() as $ancien) {
            Storage::disk($ancien->disk)->delete($ancien->chemin);
            $ancien->delete();
        }

        $doc = $demande->documents()->create([
            'type' => $type,
            'nom_original' => Str::limit($fichier->getClientOriginalName(), 200, ''),
            'disk' => self::DISK,
            'chemin' => $chemin,
            'mime' => $fichier->getMimeType() ?: 'application/octet-stream',
            'taille' => $fichier->getSize(),
            'sha256' => hash_file('sha256', $fichier->getRealPath()),
        ]);
        AuditLog::noter($demande, 'piece_televersee', 'demandeur', ['type' => $type, 'document_id' => $doc->id]);

        return $doc;
    }

    /**
     * Numéro suivant d'une séquence annuelle, unique même en concurrence :
     * incrément atomique en base (verrou de ligne MySQL, verrou d'écriture SQLite).
     */
    public function prochainNumero(string $cle, int $annee): int
    {
        return DB::transaction(function () use ($cle, $annee) {
            DB::table('sequences_annuelles')->insertOrIgnore([
                'cle' => $cle, 'annee' => $annee, 'valeur' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('sequences_annuelles')->where(['cle' => $cle, 'annee' => $annee])
                ->update(['valeur' => DB::raw('valeur + 1'), 'updated_at' => now()]);

            return (int) DB::table('sequences_annuelles')->where(['cle' => $cle, 'annee' => $annee])->value('valeur');
        }, 5);
    }

    /** Émet le ticket, passe la demande à « Ticket émis », envoie le ticket (PDF) et prévient l'équipe. */
    public function emettreTicket(AdhesionRequest $demande): Ticket
    {
        $calcul = Tarifs::calculCga((int) $demande->chiffre_affaires);
        $validite = (int) Tarifs::get('cga.ticket_validite_jours');
        $emis = now();
        $annee = (int) $emis->copy()->timezone(self::TZ)->format('Y');

        $ticket = DB::transaction(function () use ($demande, $calcul, $validite, $emis, $annee) {
            $numero = $this->prochainNumero('ticket_cga', $annee);
            $ticket = $demande->tickets()->create([
                'reference' => sprintf('TCK-CGA-%d-%04d', $annee, $numero),
                'annee' => $annee,
                'numero' => $numero,
                'statut' => 'emis',
                'droit_adhesion' => $calcul['droit_adhesion'],
                'socle_mensuel' => $calcul['socle_mensuel'],
                'mois_avance' => $calcul['mois_avance'],
                'socle_avance' => $calcul['socle_avance'],
                'total' => $calcul['total_entree'],
                'cotisation_annuelle' => $calcul['cotisation_annuelle'],
                'cotisation_mensuelle' => $calcul['cotisation_mensuelle'],
                'detail' => [
                    'calcul' => $calcul,
                    'parametres' => Tarifs::parametresCga(),
                    'frais_hors_honoraires' => Tarifs::fraisHorsHonoraires(' '),
                ],
                'emis_at' => $emis,
                // Date limite : fin de journée (heure d'Abidjan) du jour J + validité.
                'expire_at' => $emis->copy()->timezone(self::TZ)->addDays($validite)->endOfDay(),
            ]);

            $demande->forceFill([
                'statut' => 'ticket_emis',
                'mois_avance' => $calcul['mois_avance'],
                'montants' => $calcul,
                'soumis_at' => $emis,
            ])->save();

            AuditLog::noter($demande, 'ticket_emis', 'demandeur', ['reference' => $ticket->reference, 'total' => $ticket->total]);

            return $ticket;
        });

        $this->envoyerTicket($ticket);

        return $ticket;
    }

    /** E-mail au demandeur (PDF joint) et notification à l'équipe (chaîne FormSubmission). */
    public function envoyerTicket(Ticket $ticket): FormSubmissionResult
    {
        $d = $ticket->adhesion;
        $f = fn (int $n) => Tarifs::fcfa($n, ' ');
        $joursEquipe = (int) config('dck.cga.lien_pieces_equipe_jours', 7);

        $sections = [
            'Ticket' => [
                'Référence' => $ticket->reference,
                'Total à régler' => $f($ticket->total),
                'Date limite' => $ticket->expire_at->timezone(self::TZ)->format('d/m/Y'),
                'Lien du ticket' => $ticket->lien(),
            ],
            'Entreprise' => FormSubmission::fields([
                'raison_sociale' => $d->raison_sociale, 'sigle' => $d->sigle,
                'forme' => AdhesionRequest::FORMES[$d->forme_juridique] ?? $d->forme_juridique,
                'capital' => $f((int) $d->capital), 'rccm' => $d->rccm, 'ncc' => $d->ncc,
                'siege' => $d->adresseSiege(), 'telephone' => $d->telephone, 'email' => $d->email,
            ], [
                'raison_sociale' => 'Raison sociale', 'sigle' => 'Sigle', 'forme' => 'Forme juridique', 'capital' => 'Capital social',
                'rccm' => 'RCCM', 'ncc' => 'Compte contribuable (NCC)', 'siege' => 'Siège', 'telephone' => 'Téléphone', 'email' => 'E-mail',
            ]),
            'Activité et fiscalité' => FormSubmission::fields([
                'activites' => $d->activites, 'code' => $d->code_activite,
                'debut' => optional($d->date_debut_activite)->format('d/m/Y'),
                'ca' => $f((int) $d->chiffre_affaires),
                'regime' => AdhesionRequest::REGIMES[$d->regime] ?? $d->regime,
                'cdi' => $d->cdi, 'exercice' => AdhesionRequest::EXERCICES[$d->exercice_comptable] ?? $d->exercice_comptable,
            ], [
                'activites' => 'Principales activités', 'code' => 'Code activité', 'debut' => "Début d'activité",
                'ca' => "Chiffre d'affaires déclaré", 'regime' => "Régime d'imposition", 'cdi' => 'CDI de rattachement', 'exercice' => 'Exercice comptable',
            ]),
            'Signataire et social' => FormSubmission::fields([
                'nom' => $d->signataire_nom, 'qualite' => $d->signataire_qualite, 'tel' => $d->signataire_telephone,
                'email' => $d->signataire_email, 'salaries' => $d->nb_salaries,
                'cnps' => AdhesionRequest::CNPS[$d->cnps_immatricule] ?? $d->cnps_immatricule, 'cnps_num' => $d->cnps_numero,
            ], [
                'nom' => 'Signataire', 'qualite' => 'Qualité', 'tel' => 'Téléphone', 'email' => 'E-mail',
                'salaries' => 'Nombre de salariés', 'cnps' => 'Immatriculé à la CNPS', 'cnps_num' => 'Numéro CNPS',
            ]),
            'Montants' => [
                "Droit d'adhésion" => $f($ticket->droit_adhesion),
                'Socle des applications (avance)' => $f($ticket->socle_mensuel) . ' × ' . $ticket->mois_avance . ' mois = ' . $f($ticket->socle_avance),
                'Cotisation CGA annuelle' => $f($ticket->cotisation_annuelle),
                'Cotisation mensuelle' => $f($ticket->cotisation_mensuelle),
            ],
            'Pièces (liens valables ' . $joursEquipe . ' jours)' => $d->documents->mapWithKeys(fn (Document $doc) => [
                $doc->libelle() => $doc->nom_original . "\n" . $doc->lienSigne($joursEquipe * 24 * 60),
            ])->all(),
            'Contrôles' => array_filter([
                'Doublon NCC / RCCM' => $d->doublon_signale ? 'ATTENTION : NCC ou RCCM déjà présent dans une autre demande' : 'Aucun',
                'Acceptations' => 'Contrat et présentation, frais hors honoraires, données personnelles : acceptés le '
                    . optional($d->accepte_contrat_at)->timezone(self::TZ)?->format('d/m/Y à H:i'),
            ]),
        ];

        $result = $this->forms->handle(
            type: 'cga',
            data: ['reference' => $ticket->reference, 'demande' => $d->uuid],
            teamView: 'emails.team_notification',
            teamViewData: ['label' => 'Adhésion CGA, ticket ' . $ticket->reference, 'sections' => $sections],
            subject: 'Nouvelle adhésion CGA : ' . $d->raison_sociale . ' (' . $ticket->reference . ')',
            persist: null,
            clientEmail: $d->email,
            clientName: $d->signataire_nom ?: $d->raison_sociale,
            clientMail: new TicketCgaMail($ticket, 'emission'),
            demande: self::optionsDemande($ticket),
        );

        AuditLog::noter($ticket, 'ticket_envoye', 'systeme', [
            'equipe' => $result->teamNotified, 'client' => $result->clientConfirmed,
        ]);

        return $result;
    }

    /**
     * Dossier complet conservé dans le module « Demandes » du back-office au moment
     * de l'émission du ticket : toutes les réponses, les pièces (nom, taille, stockage) et le ticket.
     */
    public static function optionsDemande(Ticket $ticket): array
    {
        $d = $ticket->adhesion;
        $payload = collect($d->attributesToArray())
            ->except(['id', 'ip', 'created_at', 'updated_at'])
            ->all();
        $payload['ticket'] = [
            'reference' => $ticket->reference,
            'total' => $ticket->total,
            'emis_le' => optional($ticket->emis_at)->toDateTimeString(),
            'date_limite' => optional($ticket->expire_at)->toDateTimeString(),
        ];
        $payload['pieces'] = $d->documents()->get()->mapWithKeys(fn (Document $doc) => [$doc->type => [
            '_fichier' => true,
            'libelle' => $doc->libelle(),
            'nom' => $doc->nom_original,
            'taille' => $doc->taille,
            'type' => $doc->mime,
            'stockage' => $doc->disk . ':' . $doc->chemin,
        ]])->all();

        return [
            'payload' => $payload,
            'offre' => ['cga', 'Adhésion CGA'],
            'contact' => [
                'nom' => $d->signataire_nom,
                'entreprise' => $d->raison_sociale,
                'email' => $d->email,
                'telephone' => $d->telephone,
            ],
            'origine' => $d,
        ];
    }

    /** PDF du ticket (dompdf). */
    public function pdf(Ticket $ticket): string
    {
        return Pdf::loadView('pdf.ticket-cga', $this->donneesTicket($ticket, ' '))
            ->setPaper('a4')
            ->output();
    }

    /** Données communes à la page, au PDF et aux e-mails du ticket. */
    public function donneesTicket(Ticket $ticket, string $sep = "\u{202F}"): array
    {
        $d = $ticket->adhesion;

        return [
            'ticket' => $ticket,
            'demande' => $d,
            'f' => fn (int $n) => Tarifs::fcfa($n, $sep),
            'frais' => $ticket->detail['frais_hors_honoraires'] ?? Tarifs::fraisHorsHonoraires($sep),
            'centre' => config('dck.cga'),
            'emis' => $ticket->emis_at->copy()->timezone(self::TZ),
            'limite' => $ticket->expire_at->copy()->timezone(self::TZ),
        ];
    }

    /** Jours écoulés depuis l'émission, en jours calendaires d'Abidjan. */
    public static function joursDepuis(Carbon $emis, ?Carbon $maintenant = null): int
    {
        $maintenant ??= now();

        return (int) $emis->copy()->timezone(self::TZ)->startOfDay()->diffInDays($maintenant->copy()->timezone(self::TZ)->startOfDay());
    }
}
