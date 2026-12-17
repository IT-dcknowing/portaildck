<?php

namespace App\Services;

use App\Models\DossierCreation;
use App\Models\DossierPaiement;
use App\Models\DossierPiece;
use App\Support\Journal;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Côté client du parcours « Création d'entreprise » (spécification §1 à §5) :
 * session de l'espace « Suivi de mon dossier », barre d'avancement, réponses
 * aux 4 questions, acceptation du devis, paiement (cabinet, Wave, Orange Money),
 * dépôt des pièces et création d'un dossier depuis un devis « formalisation ».
 *
 * S'appuie sur App\Services\CreationDossiers (statuts, e-mails, historique)
 * sans le modifier.
 */
class CreationEspaceClient
{
    /** Clé de session : dossier ouvert dans l'espace de suivi (un seul à la fois). */
    public const SESSION = 'creation_suivi';

    /** Clé de session : page de confirmation accessible juste après la soumission. */
    public const SESSION_CONFIRMATION = 'creation_confirmation';

    /** Durée d'accès à la page de confirmation après la soumission. */
    public const CONFIRMATION_MINUTES = 30;

    /** Offre du catalogue qui ouvre un dossier de création. */
    public const OFFRE_FORMALISATION = 'presta-formalisation';

    /** Statuts encore « avant paiement » : un dépôt de preuve ou un choix de paiement y fait avancer le dossier. */
    private const AVANT_PAIEMENT = ['nouvelle', 'infos_completees', 'devis_envoye', 'paiement_prevu_cabinet', 'paiement_en_verification'];

    /** Choix proposés pour le local (question 3). */
    public const LOCAUX = [
        'bail' => 'Contrat de bail',
        'propriete' => 'Titre de propriété',
        'domiciliation' => 'Domiciliation',
    ];

    public function __construct(private CreationDossiers $dossiers) {}

    // ── Session de l'espace de suivi ─────────────────────────────────

    public function ouvrirSession(Request $request, DossierCreation $dossier): void
    {
        if ($request->hasSession()) {
            $request->session()->regenerate();
            $request->session()->put(self::SESSION, ['id' => $dossier->id, 'ref' => $dossier->reference]);
        }
    }

    public function fermerSession(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->forget(self::SESSION);
            $request->session()->regenerate();
        }
    }

    /** Dossier ouvert dans la session ; avec $reference, seulement s'il s'agit bien de ce dossier. */
    public function dossierEnSession(Request $request, ?string $reference = null): ?DossierCreation
    {
        $s = $request->hasSession() ? $request->session()->get(self::SESSION) : null;
        if (! is_array($s) || empty($s['id'])) {
            return null;
        }
        if ($reference !== null && $reference !== '' && strcasecmp(trim($reference), (string) ($s['ref'] ?? '')) !== 0) {
            return null;
        }
        $dossier = DossierCreation::find($s['id']);

        return $dossier && $dossier->reference === ($s['ref'] ?? null) ? $dossier : null;
    }

    public function autoriserConfirmation(Request $request, DossierCreation $dossier): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_CONFIRMATION, ['id' => $dossier->id, 'jusqua' => now()->addMinutes(self::CONFIRMATION_MINUTES)->getTimestamp()]);
        }
    }

    public function dossierConfirmation(Request $request): ?DossierCreation
    {
        $c = $request->hasSession() ? $request->session()->get(self::SESSION_CONFIRMATION) : null;
        if (! is_array($c) || empty($c['id']) || (int) ($c['jusqua'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return DossierCreation::with(['pieces', 'conseiller'])->find($c['id']);
    }

    // ── Avancement ───────────────────────────────────────────────────

    /**
     * Étapes de la barre d'avancement : statuts de config('creation.statuts') dans
     * l'ordre, « Paiement prévu au cabinet » et « Paiement en vérification » fusionnés
     * en une étape « Paiement ». « Annulé » n'est pas une étape.
     *
     * @return list<array{cle:string, libelle:string, etat:string}>  etat : fait | courant | a_venir
     */
    public static function etapes(DossierCreation $dossier): array
    {
        $etapes = [];
        foreach (config('creation.statuts', []) as $cle => $libelle) {
            if ($cle === 'annule') {
                continue;
            }
            if (in_array($cle, ['paiement_prevu_cabinet', 'paiement_en_verification'], true)) {
                if (! isset($etapes['paiement'])) {
                    $etapes['paiement'] = ['cle' => 'paiement', 'libelle' => 'Paiement'];
                }
                continue;
            }
            $etapes[$cle] = ['cle' => $cle, 'libelle' => $libelle];
        }

        $courante = in_array($dossier->statut, ['paiement_prevu_cabinet', 'paiement_en_verification'], true) ? 'paiement' : $dossier->statut;
        $cles = array_keys($etapes);
        $index = array_search($courante, $cles, true);

        $out = [];
        foreach (array_values($etapes) as $i => $e) {
            $e['etat'] = $index === false ? 'a_venir' : ($i < $index ? 'fait' : ($i === $index ? 'courant' : 'a_venir'));
            if ($e['cle'] === 'paiement' && $index !== false && $i === $index) {
                $e['libelle'] = $dossier->libelleStatut();
            }
            $out[] = $e;
        }

        return $out;
    }

    // ── Mes informations (4 questions) ───────────────────────────────

    /** @param array{nombre_associes:int, activite:string, local:string, nom_souhaite:string, nom_variante_1:string, nom_variante_2:string} $infos */
    public function enregistrerInfos(DossierCreation $dossier, array $infos): void
    {
        $dossier->forceFill(['infos' => $infos + ['enregistre_le' => now()->toIso8601String()]])->save();
        $this->dossiers->evenement($dossier, 'infos', 'client', null, 'Informations complétées par le client (associés, activité, local, nom souhaité).');

        if ($dossier->statut === 'nouvelle') {
            $this->dossiers->changerStatut($dossier, 'infos_completees', 'client', null, 'Le client a répondu aux 4 questions.');
        }
        $this->dossiers->notifierConseiller($dossier, 'Informations complétées', "Le client du dossier {$dossier->reference} a complété ses informations (associés, activité, local, nom souhaité).");
    }

    /** Conseil affiché quand il n'y a qu'un associé : forme unipersonnelle adaptée. */
    public static function suggestionForme(DossierCreation $dossier): ?string
    {
        $nb = (int) ($dossier->infos['nombre_associes'] ?? 0);
        if ($nb !== 1) {
            return null;
        }

        return match ($dossier->forme) {
            'sarl' => "Avec un seul associé, la forme adaptée est la SARLU (SARL à associé unique). Votre conseiller ajuste le dossier.",
            'sas' => "Avec un seul associé, la forme adaptée est la SASU (SAS à associé unique). Votre conseiller ajuste le dossier.",
            'sa', 'autre' => "Avec un seul associé, on propose en général une SARLU ou une SASU. Votre conseiller vous aide à choisir.",
            default => null,
        };
    }

    // ── Mon devis ────────────────────────────────────────────────────

    public static function devisPublie(DossierCreation $dossier): bool
    {
        return $dossier->devis_envoye_le !== null && $dossier->devis_montant !== null;
    }

    public function accepterDevis(DossierCreation $dossier): void
    {
        if (! self::devisPublie($dossier)) {
            throw new DomainException("Votre devis est encore en préparation.");
        }
        if ($dossier->devis_accepte_le) {
            return;
        }
        $dossier->forceFill(['devis_accepte_le' => now()])->save();
        $this->dossiers->evenement($dossier, 'devis', 'client', null, 'Devis accepté par le client.', ['montant' => $dossier->devis_montant]);
        $this->dossiers->notifierConseiller($dossier, 'Devis accepté', "Le client du dossier {$dossier->reference} a accepté le devis de ".self::montant($dossier->devis_montant).'.');
    }

    // ── Paiement ─────────────────────────────────────────────────────

    /** Montant à régler maintenant : l'acompte s'il est fixé, sinon le devis. */
    public static function montantAPayer(DossierCreation $dossier): ?int
    {
        return $dossier->acompte_montant ?: $dossier->devis_montant;
    }

    public function choisirCabinet(DossierCreation $dossier): DossierPaiement
    {
        $this->verifierPaiementPossible($dossier);
        $paiement = $dossier->paiements()->where('statut', 'prevu')->where('mode', 'cabinet')->first()
            ?? $dossier->paiements()->create(['mode' => 'cabinet', 'montant' => self::montantAPayer($dossier), 'statut' => 'prevu']);
        $dossier->forceFill(['paiement_mode' => 'cabinet'])->save();
        $this->dossiers->evenement($dossier, 'paiement', 'client', null, 'Le client réglera au cabinet.', ['paiement_id' => $paiement->id]);
        if (in_array($dossier->statut, self::AVANT_PAIEMENT, true)) {
            $this->dossiers->changerStatut($dossier, 'paiement_prevu_cabinet', 'client', null, 'Paiement prévu au cabinet.');
        }
        $this->dossiers->notifierConseiller($dossier, 'Paiement prévu au cabinet', "Le client du dossier {$dossier->reference} prévoit de régler au cabinet.");

        return $paiement;
    }

    /** Dépôt de la capture ou du reçu Wave / Orange Money : paiement « en vérification ». */
    public function deposerPreuve(DossierCreation $dossier, string $mode, UploadedFile $preuve, ?string $transaction = null): DossierPaiement
    {
        if (! in_array($mode, ['wave', 'orange_money'], true)) {
            throw new DomainException('Moyen de paiement inconnu.');
        }
        $this->verifierPaiementPossible($dossier);
        $fichier = $this->stocker($dossier, $preuve, 'paiements');

        // Un éventuel « paiement prévu au cabinet » est remplacé par ce paiement en ligne.
        $dossier->paiements()->where('statut', 'prevu')->delete();
        $paiement = $dossier->paiements()->create([
            'mode' => $mode,
            'montant' => self::montantAPayer($dossier),
            'transaction_id' => $transaction !== null && trim($transaction) !== '' ? mb_substr(trim($transaction), 0, 100) : null,
            'preuve_chemin' => $fichier['chemin'],
            'preuve_nom' => $fichier['nom'],
            'statut' => 'en_verification',
        ]);
        $dossier->forceFill(['paiement_mode' => $mode])->save();
        $libelle = config('creation.paiement.'.$mode.'.libelle', $mode);
        $this->dossiers->evenement($dossier, 'paiement', 'client', null, "Preuve de paiement {$libelle} déposée.", ['paiement_id' => $paiement->id]);
        if (in_array($dossier->statut, self::AVANT_PAIEMENT, true)) {
            $this->dossiers->changerStatut($dossier, 'paiement_en_verification', 'client', null, 'Preuve de paiement déposée, en cours de vérification.');
        }
        $this->dossiers->notifierConseiller($dossier, 'Preuve de paiement à vérifier', "Le client du dossier {$dossier->reference} a déposé une preuve de paiement {$libelle}. Vérifiez-la sur le compte du cabinet, puis validez ou refusez le paiement.");

        return $paiement;
    }

    private function verifierPaiementPossible(DossierCreation $dossier): void
    {
        if ($dossier->statut === 'annule') {
            throw new DomainException('Ce dossier est annulé.');
        }
        if (! self::devisPublie($dossier)) {
            throw new DomainException('Le paiement sera possible dès que votre devis sera publié.');
        }
        if ($dossier->paiements()->whereIn('statut', ['en_verification', 'valide'])->exists()) {
            throw new DomainException('Un paiement est déjà en cours de vérification ou validé pour ce dossier.');
        }
    }

    // ── Mes pièces ───────────────────────────────────────────────────

    public static function pieceDeposable(DossierPiece $piece): bool
    {
        return $piece->par === 'client' && in_array($piece->statut, ['manquante', 'recue', 'a_refaire'], true);
    }

    /** @param  UploadedFile[]  $fichiers */
    public function deposerPiece(DossierCreation $dossier, DossierPiece $piece, array $fichiers): void
    {
        if ($piece->dossier_id !== $dossier->id) {
            throw new DomainException('Pièce inconnue.');
        }
        if (! self::pieceDeposable($piece)) {
            throw new DomainException($piece->par === 'cabinet'
                ? 'Cette pièce est préparée par le cabinet : vous la signerez au rendez-vous.'
                : 'Cette pièce est déjà validée.');
        }

        $liste = (array) ($piece->fichiers ?? []);
        foreach ($fichiers as $f) {
            $liste[] = $this->stocker($dossier, $f, 'pieces');
        }
        $piece->forceFill(['fichiers' => $liste, 'statut' => 'recue', 'recue_le' => now()])->save();
        $this->dossiers->evenement($dossier, 'piece', 'client', null, 'Pièce déposée : '.$piece->libelle.'.', ['piece_id' => $piece->id, 'fichiers' => count($fichiers)]);
        $this->dossiers->notifierConseiller($dossier, 'Pièce déposée', "Le client du dossier {$dossier->reference} a déposé une pièce : {$piece->libelle}. Elle attend votre validation.");
    }

    /**
     * Range un fichier sur le disque privé (jamais public), sous un nom aléatoire.
     *
     * @return array{chemin:string, nom:string, taille:int, mime:string, depose_le:string}
     */
    public function stocker(DossierCreation $dossier, UploadedFile $fichier, string $sousDossier): array
    {
        $cfg = config('creation.fichiers');
        $ext = strtolower($fichier->guessExtension() ?: $fichier->getClientOriginalExtension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $chemin = Storage::disk($cfg['disque'] ?? 'local')->putFileAs(
            trim(($cfg['dossier'] ?? 'dossiers-creation'), '/').'/'.$dossier->id.'/'.$sousDossier,
            $fichier,
            Str::random(32).'.'.$ext
        );
        if (! $chemin) {
            throw new DomainException("Le fichier n'a pas pu être enregistré. Réessayez.");
        }
        $nom = Str::limit(preg_replace('/[^\pL\pN ._()-]+/u', '_', $fichier->getClientOriginalName()) ?: 'fichier.'.$ext, 150, '');

        return [
            'chemin' => $chemin,
            'nom' => $nom,
            'taille' => (int) $fichier->getSize(),
            'mime' => (string) $fichier->getMimeType(),
            'depose_le' => now()->toIso8601String(),
        ];
    }

    /** Règles de validation d'un fichier déposé : extension ET vrai type (contenu), taille maximale. */
    public static function regleFichier(): array
    {
        $cfg = config('creation.fichiers');

        return [
            'file',
            'mimes:'.implode(',', $cfg['extensions'] ?? ['pdf', 'jpg', 'jpeg', 'png']),
            'mimetypes:application/pdf,image/jpeg,image/png',
            'max:'.(int) ($cfg['taille_max_ko'] ?? 10240),
        ];
    }

    // ── Devis « Assistance à la formalisation » ──────────────────────

    public static function estDevisFormalisation(array $devis): bool
    {
        if (($devis['offre_id'] ?? null) === self::OFFRE_FORMALISATION) {
            return true;
        }

        return (bool) preg_match('/formalisation|cr[ée]ation d.?entreprise/iu', (string) ($devis['offre'] ?? ''));
    }

    /**
     * Ouvre le dossier de création d'un devis « formalisation ». N'échoue jamais :
     * en cas d'erreur, la demande de devis reste reçue et l'erreur est journalisée.
     */
    public function creerDepuisDevis(array $devis, ?int $demandeId = null): ?DossierCreation
    {
        try {
            [$dossier] = $this->dossiers->creer([
                'source' => 'devis',
                'devis_reference' => isset($devis['id']) ? mb_substr((string) $devis['id'], 0, 50) : null,
                'demande_id' => $demandeId,
                'forme' => $devis['forme'] ?? 'autre',
                'denomination' => $devis['entreprise'] ?? null,
                'client_nom' => $devis['client'],
                'client_email' => $devis['email'],
                'client_telephone' => isset($devis['tel']) ? mb_substr((string) $devis['tel'], 0, 30) : null,
                'formulaire' => $devis,
            ]);

            return $dossier;
        } catch (Throwable $e) {
            Journal::technique('creation.dossier_devis', 'erreur', 'Dossier de création non ouvert pour un devis formalisation : '.class_basename($e));

            return null;
        }
    }

    // ── Affichage ────────────────────────────────────────────────────

    public static function montant(?int $f): string
    {
        return $f === null ? '' : number_format($f, 0, ',', ' ').' F CFA';
    }

    /** Lien WhatsApp (wa.me) d'un numéro ; null s'il n'y en a pas. */
    public static function lienWhatsapp(?string $numero): ?string
    {
        $n = preg_replace('/\D/', '', (string) $numero);

        return $n === '' ? null : 'https://wa.me/'.$n;
    }

    /** Coordonnées de contact affichées : conseiller du dossier, sinon cabinet. */
    public static function contact(DossierCreation $dossier): array
    {
        $c = $dossier->conseiller;
        $telCabinet = (string) config('dck.contact_phone');
        $photo = $c?->photo;
        if ($photo && ! preg_match('#^(https?:)?//|^/#', $photo)) {
            $photo = asset('storage/'.ltrim($photo, '/'));
        }
        $nom = $c?->name ?: 'Équipe DC-KNOWING';
        $initiales = collect(preg_split('/[\s-]+/u', trim($nom)))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');

        return [
            'est_conseiller' => (bool) $c,
            'nom' => $nom,
            'photo' => $photo ?: null,
            'initiales' => $initiales ?: 'DC',
            'whatsapp' => $c?->whatsapp ?: $telCabinet,
            'lien_whatsapp' => self::lienWhatsapp($c?->whatsapp ?: $telCabinet),
            'telephone' => $telCabinet,
            'email' => (string) config('dck.contact_email'),
        ];
    }
}
