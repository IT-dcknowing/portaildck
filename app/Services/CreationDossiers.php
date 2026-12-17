<?php

namespace App\Services;

use App\Mail\DossierCreationConseillerMail;
use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Models\DossierEvenement;
use App\Models\User;
use App\Support\Journal;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Parcours « Création d'entreprise » : point d'entrée unique pour créer un
 * dossier, générer ses pièces, changer son statut (avec historique et message
 * au client), gérer le code d'accès à l'espace de suivi et prévenir le conseiller.
 * Spécification : docs/creation/parcours-creation.md (17/12/2026).
 */
class CreationDossiers
{
    /** Chemin public de l'espace « Suivi de mon dossier ». */
    public const CHEMIN_SUIVI = '/creation/suivi';

    /** Formes reçues des anciens formulaires, ramenées aux formes du parcours. */
    private const FORMES_EQUIVALENTES = ['snc' => 'autre', 'entreprise individuelle' => 'ei', 'sarl unipersonnelle' => 'sarlu'];

    public static function normaliserForme(?string $forme): string
    {
        $f = Str::lower(trim((string) $forme));
        $f = self::FORMES_EQUIVALENTES[$f] ?? $f;

        return array_key_exists($f, config('creation.formes', [])) ? $f : 'autre';
    }

    /** Pièces à fournir pour une forme : communes + propres à la forme, dans l'ordre d'affichage. */
    public static function piecesPour(string $forme): array
    {
        $base = config('creation.alias_formes.'.$forme, $forme);
        $liste = array_merge(config('creation.pieces_communes', []), config('creation.pieces_par_forme.'.$base, []));

        return array_values(array_map(fn ($p, $i) => $p + ['ordre' => $i + 1], $liste, array_keys($liste)));
    }

    /**
     * Crée le dossier, ses pièces et un code d'accès, puis envoie au client
     * l'e-mail de bienvenue (pièces, paiement, lien de suivi) et prévient le conseiller.
     *
     * @param  array{forme:string, client_nom:string, client_email:string, client_telephone?:?string,
     *               denomination?:?string, formulaire?:array, source?:string, devis_reference?:?string, demande_id?:?int}  $d
     * @return array{0: DossierCreation, 1: string}  dossier et code d'accès en clair
     */
    public function creer(array $d): array
    {
        [$dossier, $code] = DB::transaction(function () use ($d) {
            $dossier = DossierCreation::create([
                'reference' => DossierCreation::prochaineReference(),
                'source' => $d['source'] ?? 'formulaire',
                'devis_reference' => $d['devis_reference'] ?? null,
                'demande_id' => $d['demande_id'] ?? null,
                'forme' => self::normaliserForme($d['forme'] ?? null),
                'denomination' => $d['denomination'] ?? null,
                'client_nom' => $d['client_nom'],
                'client_email' => Str::lower(trim($d['client_email'])),
                'client_telephone' => $d['client_telephone'] ?? null,
                'formulaire' => $d['formulaire'] ?? null,
                'conseiller_id' => $this->conseillerParDefaut()?->id,
                'statut' => 'nouvelle',
            ]);

            foreach (self::piecesPour($dossier->forme) as $p) {
                $dossier->pieces()->create([
                    'cle' => $p['cle'], 'libelle' => $p['libelle'], 'par' => $p['par'],
                    'condition' => $p['si'] ?? null, 'ordre' => $p['ordre'], 'statut' => 'manquante',
                ]);
            }

            $code = $this->nouveauCode($dossier);
            $this->evenement($dossier, 'statut', 'systeme', null, 'Nouvelle demande reçue.', [], null, 'nouvelle');

            return [$dossier, $code];
        });

        $this->envoyerClient($dossier, 'nouvelle', ['code' => $code]);
        $this->notifierConseiller($dossier, 'Nouvelle demande de création', "Nouvelle demande de création {$dossier->reference} ({$dossier->libelleForme()}).");
        Journal::formulaire('creation_dossier', 'succes', $dossier->reference);

        return [$dossier->fresh(['pieces', 'conseiller']), $code];
    }

    /** Conseiller par défaut : compte administrateur désigné par DCK_CREATION_CONSEILLER. */
    public function conseillerParDefaut(): ?User
    {
        $email = Str::lower(trim((string) config('creation.conseiller_defaut', '')));

        return $email === '' ? null : User::where('email', $email)->where('role', 'admin')->first();
    }

    // ── Code d'accès à l'espace de suivi ──────────────────────────────

    public function nouveauCode(DossierCreation $dossier): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $dossier->forceFill([
            'code_hash' => Hash::make($code),
            'code_expire_le' => now()->addMinutes((int) config('creation.code.validite_minutes', 10080)),
            'code_tentatives' => 0,
        ])->save();

        return $code;
    }

    /** Vérifie le code ; au-delà du nombre de tentatives, le code est invalidé (il faut en redemander un). */
    public function verifierCode(DossierCreation $dossier, string $code): bool
    {
        if (! $dossier->code_hash || ! $dossier->code_expire_le || $dossier->code_expire_le->isPast()) {
            return false;
        }
        if ($dossier->code_tentatives >= (int) config('creation.code.tentatives_max', 5)) {
            return false;
        }
        if (Hash::check(preg_replace('/\D/', '', $code), $dossier->code_hash)) {
            $dossier->forceFill(['code_tentatives' => 0])->save();

            return true;
        }
        $dossier->increment('code_tentatives');
        if ($dossier->code_tentatives >= (int) config('creation.code.tentatives_max', 5)) {
            $dossier->forceFill(['code_hash' => null])->save();
            $this->evenement($dossier, 'code', 'systeme', null, 'Code invalidé après plusieurs essais erronés.');
        }

        return false;
    }

    /** Envoie un nouveau code au client (bouton « Recevoir mon code »). */
    public function envoyerCode(DossierCreation $dossier): void
    {
        $code = $this->nouveauCode($dossier);
        $this->envoyerClient($dossier, 'code', ['code' => $code]);
        $this->evenement($dossier, 'code', 'systeme', null, "Code d'accès envoyé par e-mail.");
    }

    // ── Statuts ──────────────────────────────────────────────────────

    /**
     * Change le statut, enregistre l'historique et prévient le client.
     * Règle : aucune démarche (statuts après paiement) tant que le paiement n'est pas validé.
     *
     * @throws DomainException statut inconnu ou paiement non validé
     */
    public function changerStatut(DossierCreation $dossier, string $statut, string $acteur = 'conseiller', ?User $user = null, ?string $message = null, array $details = [], bool $notifierClient = true): DossierCreation
    {
        if (! array_key_exists($statut, config('creation.statuts', []))) {
            throw new DomainException("Statut inconnu : {$statut}.");
        }
        if (in_array($statut, config('creation.statuts_apres_paiement', []), true) && ! $dossier->estPaye()) {
            throw new DomainException("Aucune démarche ne commence tant que le paiement (ou l'acompte) n'est pas validé.");
        }

        $avant = $dossier->statut;
        if ($avant === $statut) {
            return $dossier;
        }
        $dossier->forceFill(['statut' => $statut, 'nb_relances' => 0, 'derniere_relance_le' => null, 'alerte_conseiller_le' => null])->save();
        $this->evenement($dossier, 'statut', $acteur, $user, $message ?? config('creation.statuts.'.$statut), $details, $avant, $statut);

        if ($acteur === 'conseiller') {
            Journal::admin('creation.statut', ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference], 'succes', $avant.' → '.$statut);
        }
        if ($notifierClient) {
            $this->envoyerClient($dossier, $statut, $details);
        }

        return $dossier;
    }

    /** Après paiement : passe en « Pièces complètes » quand toutes les pièces du client sont validées ou non concernées. */
    public function verifierPiecesCompletes(DossierCreation $dossier): bool
    {
        if ($dossier->statut !== 'paye') {
            return false;
        }
        $restantes = $dossier->pieces()->where('par', 'client')->whereNotIn('statut', ['validee', 'non_concernee'])->count();
        if ($restantes > 0) {
            return false;
        }
        $this->changerStatut($dossier, 'pieces_completes', 'systeme', null, 'Toutes les pièces sont validées.');

        return true;
    }

    // ── Historique, messages ─────────────────────────────────────────

    public function evenement(DossierCreation $dossier, string $type, string $acteur = 'systeme', ?User $user = null, ?string $message = null, array $details = [], ?string $avant = null, ?string $apres = null): DossierEvenement
    {
        return $dossier->evenements()->create([
            'type' => $type, 'acteur' => $acteur, 'user_id' => $user?->id,
            'statut_avant' => $avant, 'statut_apres' => $apres,
            'message' => $message, 'details' => $details ?: null, 'created_at' => now(),
        ]);
    }

    /** E-mail au client pour un événement du parcours ; n'échoue jamais (journalisé). */
    public function envoyerClient(DossierCreation $dossier, string $evenement, array $donnees = []): void
    {
        try {
            $mail = new DossierCreationMail($dossier->fresh(['pieces', 'conseiller']), $evenement, $donnees);
            Mail::to($dossier->client_email, $dossier->client_nom)->send($mail);
            $this->evenement($dossier, 'message', 'systeme', null, 'E-mail envoyé au client : « '.$mail->contenu()[1].' »', ['evenement' => $evenement]);
        } catch (Throwable $e) {
            Journal::technique('creation.mail_client', 'erreur', 'Envoi impossible ('.$evenement.') pour '.$dossier->reference.' : '.class_basename($e));
        }
    }

    /** Prévient le conseiller du dossier (ou l'équipe s'il n'y en a pas) ; n'échoue jamais. */
    public function notifierConseiller(DossierCreation $dossier, string $sujet, string $texte): void
    {
        $dest = $dossier->conseiller?->email ? [$dossier->conseiller->email] : (array) config('dck.notify_recipients', []);
        if (! $dest) {
            return;
        }
        try {
            Mail::to($dest)->send(new DossierCreationConseillerMail($dossier, $sujet, $texte));
        } catch (Throwable $e) {
            Journal::technique('creation.mail_conseiller', 'erreur', 'Notification impossible pour '.$dossier->reference.' : '.class_basename($e));
        }
    }

    public static function lienSuivi(DossierCreation $dossier): string
    {
        return url(self::CHEMIN_SUIVI).'?ref='.urlencode($dossier->reference);
    }
}
