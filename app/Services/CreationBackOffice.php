<?php

namespace App\Services;

use App\Models\DossierCreation;
use App\Models\DossierDocument;
use App\Models\DossierPaiement;
use App\Models\DossierPiece;
use App\Models\User;
use App\Support\Journal;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Traitement d'un dossier de création par le cabinet (spécification §4 à §6) :
 * devis, pièces, paiements, étapes CEPICI, documents finaux, relances.
 * S'appuie sur CreationDossiers (statuts, historique, e-mails) sans le modifier.
 * Chaque opération est journalisée (Journal::admin) et ajoutée à l'historique.
 */
class CreationBackOffice
{
    /** Statuts où le dossier attend une action du client (relances). */
    public const STATUTS_ATTENTE_CLIENT = ['nouvelle', 'devis_envoye', 'paye'];

    /** Statuts terminés : plus aucune action possible. */
    public const STATUTS_TERMINES = ['cloture', 'annule'];

    public function __construct(private CreationDossiers $service) {}

    // ── Conseiller ───────────────────────────────────────────────────

    public function attribuerConseiller(DossierCreation $dossier, ?User $conseiller, User $par): void
    {
        if ($conseiller && $conseiller->role !== 'admin') {
            throw new DomainException("Le conseiller doit être un compte administrateur.");
        }
        if ((int) $dossier->conseiller_id === (int) $conseiller?->id) {
            return;
        }
        $dossier->forceFill(['conseiller_id' => $conseiller?->id])->save();
        $nom = $conseiller ? ($conseiller->name ?: $conseiller->email) : 'aucun';
        $this->service->evenement($dossier, 'conseiller', 'conseiller', $par, 'Conseiller attribué : '.$nom.'.');
        $this->journal('creation.conseiller', $dossier, 'Conseiller : '.$nom);

        if ($conseiller && $conseiller->id !== $par->id) {
            $this->service->notifierConseiller($dossier->fresh('conseiller'), 'Dossier de création attribué', "Le dossier {$dossier->reference} vous est attribué.");
        }
    }

    // ── Devis ────────────────────────────────────────────────────────

    /** Enregistre le devis ; s'il est publié, le client reçoit l'e-mail « Devis envoyé ». */
    public function enregistrerDevis(DossierCreation $dossier, int $montant, ?int $acompte, ?string $detail, bool $publier, User $par): void
    {
        $this->exigerEnCours($dossier);
        if ($dossier->estPaye()) {
            throw new DomainException('Le paiement est déjà validé : le devis ne peut plus être modifié.');
        }
        if ($acompte !== null && $acompte > $montant) {
            throw new DomainException("L'acompte ne peut pas dépasser le montant du devis.");
        }
        $dossier->forceFill(['devis_montant' => $montant, 'acompte_montant' => $acompte, 'devis_detail' => $detail])->save();
        $resume = 'Devis : '.self::montant($montant).($acompte ? ', acompte '.self::montant($acompte) : '');

        if (! $publier) {
            $this->service->evenement($dossier, 'devis', 'conseiller', $par, $resume.' (enregistré, non publié).');
            $this->journal('creation.devis', $dossier, $resume.' (brouillon)');

            return;
        }

        $dossier->forceFill(['devis_envoye_le' => now()])->save();
        $this->service->evenement($dossier, 'devis', 'conseiller', $par, $resume.' (publié).');
        if (in_array($dossier->statut, ['nouvelle', 'infos_completees'], true)) {
            $this->service->changerStatut($dossier, 'devis_envoye', 'conseiller', $par, 'Devis publié.');
        } else {
            // Devis révisé : le statut ne recule pas, le client reçoit le devis mis à jour.
            $this->service->envoyerClient($dossier, 'devis_envoye');
        }
        $this->journal('creation.devis_publie', $dossier, $resume);
    }

    // ── Pièces ───────────────────────────────────────────────────────

    /** Valider, À refaire (commentaire obligatoire), Non concernée ou Manquante. */
    public function changerStatutPiece(DossierCreation $dossier, DossierPiece $piece, string $statut, ?string $commentaire, User $par): void
    {
        $this->exigerPieceDuDossier($dossier, $piece);
        $this->exigerEnCours($dossier);
        $commentaire = trim((string) $commentaire) ?: null;

        match ($statut) {
            'validee' => $piece->forceFill(['statut' => 'validee', 'validee_le' => now(), 'commentaire' => null]),
            'a_refaire' => $commentaire === null
                ? throw new DomainException('Indiquez au client ce qui est à refaire (commentaire obligatoire).')
                : $piece->forceFill(['statut' => 'a_refaire', 'commentaire' => $commentaire, 'validee_le' => null]),
            'non_concernee' => $piece->condition === null
                ? throw new DomainException('Seules les pièces conditionnelles peuvent être marquées « Non concernée ».')
                : $piece->forceFill(['statut' => 'non_concernee', 'commentaire' => null, 'validee_le' => null]),
            'manquante' => $piece->forceFill(['statut' => 'manquante', 'commentaire' => null, 'validee_le' => null]),
            'recue' => $piece->forceFill(['statut' => 'recue', 'validee_le' => null]),
            default => throw new DomainException('Statut de pièce inconnu.'),
        };
        $piece->save();

        $libelleStatut = config('creation.statuts_pieces.'.$statut, $statut);
        $this->service->evenement($dossier, 'piece', 'conseiller', $par, "Pièce « {$piece->libelle} » : {$libelleStatut}.".($statut === 'a_refaire' ? ' '.$commentaire : ''), ['piece' => $piece->cle, 'statut' => $statut]);
        $this->journal('creation.piece', $dossier, $piece->cle.' : '.$statut);

        if ($statut === 'a_refaire') {
            $this->service->envoyerClient($dossier, 'piece_a_refaire', ['piece' => $piece->libelle, 'commentaire' => $commentaire]);
        }
        if (in_array($statut, ['validee', 'non_concernee'], true)) {
            $this->service->verifierPiecesCompletes($dossier->fresh());
        }
    }

    /** Fichier reçu par e-mail ou au cabinet, ajouté à la pièce par le conseiller. */
    public function ajouterFichierPiece(DossierCreation $dossier, DossierPiece $piece, UploadedFile $fichier, User $par): void
    {
        $this->exigerPieceDuDossier($dossier, $piece);
        $this->exigerEnCours($dossier);
        $chemin = $this->stocker($dossier, $fichier, 'pieces');
        $fichiers = $piece->fichiers ?? [];
        $fichiers[] = [
            'chemin' => $chemin, 'nom' => self::nomPropre($fichier), 'taille' => $fichier->getSize(),
            'mime' => $fichier->getMimeType(), 'depose_le' => now()->toIso8601String(), 'par' => 'conseiller',
        ];
        $piece->forceFill([
            'fichiers' => $fichiers,
            'statut' => in_array($piece->statut, ['validee'], true) ? $piece->statut : 'recue',
            'recue_le' => now(),
        ])->save();
        $this->service->evenement($dossier, 'piece', 'conseiller', $par, "Fichier ajouté par le cabinet à la pièce « {$piece->libelle} ».", ['piece' => $piece->cle]);
        $this->journal('creation.piece_fichier', $dossier, $piece->cle);
    }

    // ── Paiements ────────────────────────────────────────────────────

    /** Valide une preuve Wave / Orange Money : dossier « Payé », reçu par e-mail. */
    public function validerPaiement(DossierCreation $dossier, DossierPaiement $paiement, int $montant, User $par): void
    {
        $this->exigerPaiementDuDossier($dossier, $paiement);
        $this->exigerEnCours($dossier);
        if (! in_array($paiement->statut, ['prevu', 'en_verification'], true)) {
            throw new DomainException('Ce paiement a déjà été traité.');
        }
        $paiement->forceFill(['statut' => 'valide', 'montant' => $montant, 'traite_par' => $par->id, 'traite_le' => now(), 'motif_refus' => null])->save();
        $this->apresPaiementValide($dossier, $paiement, $par, 'Paiement validé');
    }

    /** Encaissement au cabinet : paiement validé directement, reçu par e-mail. */
    public function encaisserAuCabinet(DossierCreation $dossier, int $montant, User $par): DossierPaiement
    {
        $this->exigerEnCours($dossier);
        $paiement = $dossier->paiements()->create([
            'mode' => 'cabinet', 'montant' => $montant, 'statut' => 'valide',
            'traite_par' => $par->id, 'traite_le' => now(),
        ]);
        // Un paiement « prévu au cabinet » en attente est soldé par cet encaissement.
        $dossier->paiements()->where('mode', 'cabinet')->where('statut', 'prevu')->update(['statut' => 'valide', 'traite_par' => $par->id, 'traite_le' => now()]);
        $this->apresPaiementValide($dossier, $paiement, $par, 'Encaissement au cabinet');

        return $paiement;
    }

    public function refuserPaiement(DossierCreation $dossier, DossierPaiement $paiement, string $motif, User $par): void
    {
        $this->exigerPaiementDuDossier($dossier, $paiement);
        $this->exigerEnCours($dossier);
        $motif = trim($motif);
        if ($motif === '') {
            throw new DomainException('Le motif du refus est obligatoire.');
        }
        if (! in_array($paiement->statut, ['prevu', 'en_verification'], true)) {
            throw new DomainException('Ce paiement a déjà été traité.');
        }
        $paiement->forceFill(['statut' => 'refuse', 'motif_refus' => $motif, 'traite_par' => $par->id, 'traite_le' => now()])->save();
        $this->service->evenement($dossier, 'paiement', 'conseiller', $par, 'Paiement refusé : '.$motif, ['paiement_id' => $paiement->id]);

        // Retour à « Devis envoyé » sans message générique : le client reçoit le motif.
        if (in_array($dossier->statut, ['paiement_en_verification', 'paiement_prevu_cabinet'], true) && ! $dossier->estPaye()) {
            $this->service->changerStatut($dossier, 'devis_envoye', 'conseiller', $par, 'Paiement refusé, retour au devis.', [], false);
        }
        $this->service->envoyerClient($dossier, 'paiement_refuse', ['motif' => $motif]);
        $this->journal('creation.paiement_refuse', $dossier, self::libelleMode($paiement->mode));
    }

    private function apresPaiementValide(DossierCreation $dossier, DossierPaiement $paiement, User $par, string $titre): void
    {
        $mode = self::libelleMode($paiement->mode);
        $this->service->evenement($dossier, 'paiement', 'conseiller', $par, $titre.' : '.self::montant((int) $paiement->montant).' ('.$mode.').', ['paiement_id' => $paiement->id]);
        $dossier->forceFill(['paiement_mode' => $paiement->mode])->save();

        // Le statut n'avance que si les démarches n'ont pas déjà commencé (cas d'un solde).
        if (! in_array($dossier->statut, config('creation.statuts_apres_paiement', []), true)) {
            $this->service->changerStatut($dossier, 'paye', 'conseiller', $par, $titre.'.', [], false);
        }
        $this->service->envoyerClient($dossier, 'paye', ['montant' => (int) $paiement->montant, 'mode_libelle' => $mode]);
        $this->journal('creation.paiement_valide', $dossier, self::montant((int) $paiement->montant).' ('.$mode.')');
        $this->service->verifierPiecesCompletes($dossier->fresh());
    }

    // ── Étapes ───────────────────────────────────────────────────────

    public function actesSignes(DossierCreation $dossier, User $par): void
    {
        $this->exigerEnCours($dossier);
        // Pas de message au client pour cette étape (spécification §5).
        $this->service->changerStatut($dossier, 'actes_signes', 'conseiller', $par, 'Actes signés.', [], false);
    }

    public function deposerCepici(DossierCreation $dossier, string $numero, User $par): void
    {
        $this->exigerEnCours($dossier);
        $numero = trim($numero);
        if ($numero === '') {
            throw new DomainException('Le numéro de dossier CEPICI est obligatoire.');
        }
        // changerStatut refuse (DomainException) tant que le paiement n'est pas validé.
        $this->service->changerStatut($dossier, 'depose_cepici', 'conseiller', $par, 'Déposé au CEPICI (n° '.$numero.').', ['cepici_numero' => $numero], false);
        $dossier->forceFill(['cepici_numero' => $numero])->save();
        $this->service->envoyerClient($dossier, 'depose_cepici');
    }

    /** Dépose un document final ; RCCM et DFE font avancer le dossier. */
    public function deposerDocument(DossierCreation $dossier, string $type, UploadedFile $fichier, ?string $libelle, User $par): DossierDocument
    {
        $this->exigerEnCours($dossier);
        $types = config('creation.documents_finaux', []);
        if (! array_key_exists($type, $types)) {
            throw new DomainException('Type de document inconnu.');
        }
        $cible = ['rccm' => 'rccm_obtenu', 'dfe' => 'dfe_obtenue'][$type] ?? null;
        if ($cible && ! $dossier->estPaye()) {
            throw new DomainException("Aucune démarche ne commence tant que le paiement (ou l'acompte) n'est pas validé.");
        }

        $libelle = trim((string) $libelle) ?: $types[$type];
        $document = $dossier->documents()->create([
            'type' => $type, 'libelle' => $libelle, 'chemin' => $this->stocker($dossier, $fichier, 'documents'),
            'nom' => self::nomPropre($fichier), 'depose_par' => $par->id,
        ]);
        $this->service->evenement($dossier, 'document', 'conseiller', $par, 'Document déposé : '.$libelle.'.', ['document_id' => $document->id, 'type' => $type]);
        $this->journal('creation.document', $dossier, $type);

        if ($type === 'rccm' && ! $dossier->immatricule_le) {
            $dossier->forceFill(['immatricule_le' => now()])->save();
        }
        if ($cible && $this->avance($dossier->statut, $cible)) {
            $this->service->changerStatut($dossier, $cible, 'conseiller', $par, $libelle.' obtenu(e).', ['document' => $libelle]);
        } else {
            $this->service->envoyerClient($dossier, 'document_disponible', ['document' => $libelle]);
        }

        return $document;
    }

    public function cloturer(DossierCreation $dossier, User $par): void
    {
        $this->exigerEnCours($dossier);
        $this->service->changerStatut($dossier, 'cloture', 'conseiller', $par, 'Dossier clôturé.');
    }

    public function annuler(DossierCreation $dossier, string $motif, bool $prevenirClient, User $par): void
    {
        $this->exigerEnCours($dossier);
        $motif = trim($motif);
        if ($motif === '') {
            throw new DomainException("Le motif de l'annulation est obligatoire.");
        }
        $this->service->changerStatut($dossier, 'annule', 'conseiller', $par, 'Dossier annulé : '.$motif, ['motif' => $motif], $prevenirClient);
    }

    // ── Relances automatiques (§5) ───────────────────────────────────

    /**
     * Relance J+2 et J+5 (depuis le dernier changement de statut) quand le dossier attend
     * le client, alerte au conseiller à J+7 (une fois), relance du casier judiciaire
     * 60 jours après l'immatriculation (une fois). Idempotente.
     *
     * @return list<array{reference:string, action:string, detail:string}>
     */
    public function relancer(bool $simulation = false, ?Carbon $maintenant = null): array
    {
        $maintenant ??= now();
        $jours = array_values(array_map('intval', config('creation.relances.jours', [2, 5])));
        sort($jours);
        $alerte = (int) config('creation.relances.alerte_conseiller', 7);
        $casierJours = (int) config('creation.relances.casier_apres_immatriculation', 60);
        $actions = [];

        $dossiers = DossierCreation::with(['pieces', 'conseiller'])->whereIn('statut', self::STATUTS_ATTENTE_CLIENT)->orderBy('id')->get();
        foreach ($dossiers as $dossier) {
            $manque = $this->manque($dossier);
            if ($manque === null) {
                continue;
            }
            $depuis = $this->dernierChangementStatut($dossier);
            $ecoules = (int) $depuis->copy()->startOfDay()->diffInDays($maintenant->copy()->startOfDay());
            $dues = count(array_filter($jours, fn ($j) => $ecoules >= $j));

            if ($dues > (int) $dossier->nb_relances && ! $dossier->derniere_relance_le?->isSameDay($maintenant)) {
                $actions[] = ['reference' => $dossier->reference, 'action' => 'relance', 'detail' => "J+{$ecoules} : {$manque}"];
                if (! $simulation) {
                    $dossier->forceFill(['nb_relances' => $dues, 'derniere_relance_le' => $maintenant])->save();
                    $this->service->evenement($dossier, 'relance', 'systeme', null, "Relance automatique (J+{$ecoules}) : {$manque}.");
                    $this->service->envoyerClient($dossier, 'relance', ['manque' => $manque]);
                }
            }
            if ($ecoules >= $alerte && ! $dossier->alerte_conseiller_le) {
                $actions[] = ['reference' => $dossier->reference, 'action' => 'alerte_conseiller', 'detail' => "J+{$ecoules} : {$manque}"];
                if (! $simulation) {
                    $dossier->forceFill(['alerte_conseiller_le' => $maintenant])->save();
                    $this->service->evenement($dossier, 'relance', 'systeme', null, "Alerte au conseiller (J+{$ecoules}) : le dossier attend toujours {$manque}.");
                    $this->service->notifierConseiller($dossier, 'Dossier de création en attente', "Le dossier {$dossier->reference} attend depuis {$ecoules} jours : {$manque}. Deux relances ont été envoyées au client ; un appel ou un message WhatsApp est conseillé.");
                }
            }
        }

        $casiers = DossierCreation::with('pieces')
            ->whereNotNull('immatricule_le')->whereNull('relance_casier_le')
            ->where('immatricule_le', '<=', $maintenant->copy()->subDays($casierJours))
            ->where('statut', '!=', 'annule')->orderBy('id')->get();
        foreach ($casiers as $dossier) {
            $casier = $dossier->pieces->firstWhere('cle', 'casier');
            if (! $casier || in_array($casier->statut, ['validee', 'non_concernee'], true)) {
                continue;
            }
            $actions[] = ['reference' => $dossier->reference, 'action' => 'relance_casier', 'detail' => 'Immatriculé le '.$dossier->immatricule_le->format('d/m/Y')];
            if (! $simulation) {
                $dossier->forceFill(['relance_casier_le' => $maintenant])->save();
                $this->service->evenement($dossier, 'relance', 'systeme', null, 'Relance automatique : casier judiciaire à transmettre avant 75 jours.');
                $this->service->envoyerClient($dossier, 'relance_casier');
            }
        }

        return $actions;
    }

    /** Ce que le dossier attend du client, ou null s'il n'attend rien de lui. */
    public function manque(DossierCreation $dossier): ?string
    {
        return match ($dossier->statut) {
            'nouvelle' => 'vos réponses aux 4 questions (associés, activité, local, nom souhaité)',
            'devis_envoye' => "votre paiement (ou l'acompte) pour démarrer les démarches",
            'paye' => ($p = $dossier->pieces->where('par', 'client')->whereIn('statut', ['manquante', 'a_refaire']))->isEmpty()
                ? null
                : 'les pièces suivantes : '.$p->map(fn ($x) => Str::limit($x->libelle, 90))->implode(' ; '),
            default => null,
        };
    }

    public function dernierChangementStatut(DossierCreation $dossier): Carbon
    {
        $date = $dossier->evenements()->getQuery()->reorder()->where('type', 'statut')->max('created_at');

        return $date ? Carbon::parse($date) : Carbon::parse($dossier->created_at);
    }

    // ── Fichiers ─────────────────────────────────────────────────────

    public static function disque(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('creation.fichiers.disque', 'local'));
    }

    private function stocker(DossierCreation $dossier, UploadedFile $fichier, string $sousDossier): string
    {
        $ext = strtolower($fichier->getClientOriginalExtension() ?: $fichier->guessExtension() ?: 'bin');
        $nom = now()->format('YmdHis').'-'.Str::random(12).'.'.$ext;
        $chemin = self::disque()->putFileAs(config('creation.fichiers.dossier', 'dossiers-creation').'/'.$dossier->id.'/'.$sousDossier, $fichier, $nom);
        if (! $chemin) {
            throw new DomainException("Le fichier n'a pas pu être enregistré.");
        }

        return $chemin;
    }

    private static function nomPropre(UploadedFile $fichier): string
    {
        $nom = preg_replace('/[^\pL\pN ._()-]+/u', '_', $fichier->getClientOriginalName()) ?: 'fichier';

        return mb_substr($nom, 0, 180);
    }

    // ── Outils ───────────────────────────────────────────────────────

    public static function montant(int $f): string
    {
        return number_format($f, 0, ',', ' ').' F CFA';
    }

    public static function libelleMode(?string $mode): string
    {
        return config('creation.paiement.'.$mode.'.libelle', (string) $mode);
    }

    /** Vrai si $cible est après $actuel dans l'ordre des statuts. */
    private function avance(string $actuel, string $cible): bool
    {
        $ordre = array_keys(config('creation.statuts', []));

        return array_search($cible, $ordre, true) > array_search($actuel, $ordre, true);
    }

    private function exigerEnCours(DossierCreation $dossier): void
    {
        if (in_array($dossier->statut, self::STATUTS_TERMINES, true)) {
            throw new DomainException('Ce dossier est '.Str::lower($dossier->libelleStatut()).' : aucune modification possible.');
        }
    }

    private function exigerPieceDuDossier(DossierCreation $dossier, DossierPiece $piece): void
    {
        abort_unless((int) $piece->dossier_id === (int) $dossier->id, 404);
    }

    private function exigerPaiementDuDossier(DossierCreation $dossier, DossierPaiement $paiement): void
    {
        abort_unless((int) $paiement->dossier_id === (int) $dossier->id, 404);
    }

    private function journal(string $action, DossierCreation $dossier, ?string $message = null): void
    {
        Journal::admin($action, ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference], 'succes', $message);
    }
}
