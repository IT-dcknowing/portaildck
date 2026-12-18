<?php

namespace App\Services;

use App\Models\DossierCreation;
use App\Models\DossierMessage;
use App\Models\EmailNonRattache;
use App\Models\User;
use App\Support\EmailEntrant;
use App\Support\Journal;
use DomainException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Traitement unique des e-mails reçus (relève IMAP et webhook) :
 * doublon ? réponse automatique ? boucle ? puis rattachement au dossier
 * (In-Reply-To / References, référence CRE-AAAA-NNNNN, adresse de l'expéditeur),
 * stockage privé des pièces jointes, statut, historique et notification du cabinet.
 * Sinon : « e-mail non rattaché », visible dans l'administration.
 */
class ReponsesEntrantes
{
    public const RATTACHE = 'rattache';

    public const NON_RATTACHE = 'non_rattache';

    public const DOUBLON = 'doublon';

    public const IGNORE = 'ignore';

    /** Statuts que l'arrivée d'une réponse fait évoluer ; au-delà, le statut posé par le cabinet est gardé. */
    private const STATUTS_AUTOMATIQUES = ['nouvelle', 'confirmation_envoyee', 'attente_reponse', 'reponse_recue', 'documents_recus'];

    public function __construct(private CreationDossiers $dossiers) {}

    /**
     * @return array{statut:string, raison?:string, dossier?:DossierCreation, message?:DossierMessage, email?:EmailNonRattache}
     */
    public function traiter(EmailEntrant $email, string $canal): array
    {
        $id = $email->identifiant();
        if ($this->dejaRecu($id)) {
            return ['statut' => self::DOUBLON];
        }
        if ($this->vientDuCabinet($email)) {
            return $this->ignorer('boucle', $canal, $email);
        }
        if ($email->estAvisNonRemise()) {
            // Boîte partagée : seuls les avis qui concernent un e-mail de formalisation sont gardés.
            if (config('creation.reception.boite_partagee', true) && ! $this->sembleLie($email) && ! $this->citeUnEnvoi($email)) {
                return ['statut' => self::IGNORE, 'raison' => 'hors_sujet'];
            }

            return $this->nonRattache($email, $canal, 'non_remise');
        }
        if ($email->estReponseAutomatique()) {
            return $this->ignorer('reponse_automatique', $canal, $email);
        }

        [$dossier, $motif] = $this->trouverDossier($email);
        if (! $dossier) {
            // Boîte partagée (infos@) : le courrier ordinaire du cabinet reste à l'équipe, sans trace dans le portail.
            if ($motif === 'inconnu' && config('creation.reception.boite_partagee', true) && ! $this->sembleLie($email)) {
                return ['statut' => self::IGNORE, 'raison' => 'hors_sujet'];
            }

            return $this->nonRattache($email, $canal, $motif);
        }

        try {
            $message = $dossier->messages()->create($this->colonnes($email, $canal) + ['sens' => 'entrant', 'type' => 'reponse']);
        } catch (QueryException $e) {
            if ($this->dejaRecu($id)) {
                return ['statut' => self::DOUBLON]; // même message reçu en parallèle (webhook rejoué)
            }

            throw $e;
        }
        [$stockees, $ignorees] = $this->stockerPieces($email, $this->disque(), $this->repertoireDossier($dossier).'/'.$message->id);
        $message->forceFill(['pieces_jointes' => $stockees ?: null, 'pieces_ignorees' => $ignorees ?: null])->save();
        $this->appliquerReponse($dossier, $message);
        $this->notifierReponse($dossier, $message);

        return ['statut' => self::RATTACHE, 'dossier' => $dossier, 'message' => $message];
    }

    /** @return array{0:?DossierCreation, 1:string} dossier trouvé, ou motif de non-rattachement */
    public function trouverDossier(EmailEntrant $email): array
    {
        // 1. Réponse à un de nos e-mails (ou à une réponse déjà rattachée).
        if ($ids = $email->idsCites()) {
            $dossierId = DossierMessage::whereIn('message_id', $ids)->orderByRaw("CASE WHEN sens = 'sortant' THEN 0 ELSE 1 END")->value('dossier_id');
            if ($dossierId && ($d = DossierCreation::find($dossierId))) {
                return [$d, 'fil'];
            }
        }

        // 2. Référence du dossier dans l'objet, puis dans le corps.
        foreach ([$email->objet, $email->texteLisible()] as $texte) {
            if (preg_match_all('/\bCRE-\d{4}-\d{5}\b/i', $texte, $m)) {
                foreach (array_unique(array_map('strtoupper', $m[0])) as $ref) {
                    if ($d = DossierCreation::where('reference', $ref)->first()) {
                        return [$d, 'reference'];
                    }
                }
            }
        }

        // 3. Adresse de l'expéditeur : seulement si elle correspond à un seul dossier ouvert.
        if ($email->de !== '') {
            $ouverts = DossierCreation::where('client_email', $email->de)
                ->whereNotIn('statut', config('creation.statuts_termines', []))->limit(2)->get();
            if ($ouverts->count() === 1) {
                return [$ouverts->first(), 'expediteur'];
            }
            if ($ouverts->count() > 1) {
                return [null, 'plusieurs_dossiers'];
            }
        }

        return [null, 'inconnu'];
    }

    /** Rattachement manuel d'un e-mail non rattaché (administration). */
    public function rattacher(EmailNonRattache $email, DossierCreation $dossier, User $par): DossierMessage
    {
        if ($email->traite_le) {
            throw new DomainException('Cet e-mail a déjà été traité.');
        }
        $message = $dossier->messages()->create([
            'sens' => 'entrant', 'type' => 'reponse', 'canal' => $email->canal,
            'message_id' => $email->message_id, 'in_reply_to' => $email->in_reply_to, 'references' => $email->references,
            'de' => $email->de, 'de_nom' => $email->de_nom, 'a' => $email->a, 'objet' => $email->objet,
            'texte' => $email->texte, 'texte_complet' => $email->texte_complet,
            'pieces_jointes' => $email->pieces_jointes, 'pieces_ignorees' => $email->pieces_ignorees,
            'details' => ['rattache_manuellement' => true], 'user_id' => $par->id,
            'date_message' => $email->date_message ?? $email->created_at,
        ]);
        // Le Message-ID passe au dossier : la ligne non rattachée garde une trace sans doublon d'unicité.
        $email->forceFill(['message_id' => null, 'dossier_id' => $dossier->id, 'traite_par' => $par->id, 'traite_le' => now()])->save();
        $this->appliquerReponse($dossier, $message, $par);
        Journal::admin('creation.email_rattache', ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference]);

        return $message;
    }

    // ── Étapes ───────────────────────────────────────────────────────

    private function dejaRecu(string $id): bool
    {
        return DossierMessage::where('message_id', $id)->exists() || EmailNonRattache::where('message_id', $id)->exists();
    }

    /** L'avis de non-remise cite le Message-ID d'un e-mail envoyé par le portail. */
    private function citeUnEnvoi(EmailEntrant $email): bool
    {
        if ($email->idsCites() && DossierMessage::whereIn('message_id', $email->idsCites())->exists()) {
            return true;
        }
        $corps = $email->texte.' '.$email->html;

        return (bool) preg_match('/cre-\d{4}-\d{5}\.[a-z0-9]{16}@/i', $corps);
    }

    /** E-mail sans dossier trouvé mais qui parle visiblement d'une demande de formalisation. */
    private function sembleLie(EmailEntrant $email): bool
    {
        return (bool) preg_match('/\bCRE-\d{4}-\d{3,5}\b|formalisation/iu', $email->objet.' '.mb_substr($email->texteLisible(), 0, 20000));
    }

    /** Message envoyé depuis une adresse du cabinet (copie, boucle de réponse automatique) : jamais traité. */
    private function vientDuCabinet(EmailEntrant $email): bool
    {
        $nos = array_map('strtolower', array_filter(array_merge(
            [config('mail.from.address'), CreationDossiers::adresseReception(), config('creation.reception.imap.username')],
            (array) config('creation.reception.adresses_cabinet', [])
        )));

        return $email->de !== '' && in_array($email->de, $nos, true);
    }

    private function ignorer(string $raison, string $canal, EmailEntrant $email): array
    {
        // Boîte partagée : seuls les messages liés à une demande de formalisation laissent une trace.
        if (! config('creation.reception.boite_partagee', true) || $this->sembleLie($email)) {
            Journal::technique('creation.email_ignore', 'succes', 'E-mail entrant ignoré ('.$raison.', '.$canal.').');
        }

        return ['statut' => self::IGNORE, 'raison' => $raison];
    }

    private function colonnes(EmailEntrant $email, string $canal): array
    {
        $texte = $email->texteLisible();

        return [
            'canal' => $canal,
            'message_id' => $email->identifiant(),
            'in_reply_to' => $email->inReplyTo,
            'references' => $email->references ? implode(' ', $email->references) : null,
            'de' => mb_substr($email->de, 0, 255),
            'de_nom' => $email->deNom,
            'a' => $email->a !== '' ? $email->a : null,
            'objet' => $email->objet,
            'texte' => EmailEntrant::sansCitation($texte),
            'texte_complet' => $texte,
            'date_message' => $email->date ?? now(),
        ];
    }

    private function nonRattache(EmailEntrant $email, string $canal, string $motif): array
    {
        try {
            $ligne = EmailNonRattache::create($this->colonnes($email, $canal) + ['motif' => $motif]);
        } catch (QueryException $e) {
            if ($this->dejaRecu($email->identifiant())) {
                return ['statut' => self::DOUBLON];
            }

            throw $e;
        }
        $dossierPj = trim((string) config('creation.pieces_jointes.dossier_non_rattaches', 'emails-entrants'), '/');
        [$stockees, $ignorees] = $this->stockerPieces($email, $this->disque(), $dossierPj.'/non-rattaches/'.$ligne->id);
        $ligne->forceFill(['pieces_jointes' => $stockees ?: null, 'pieces_ignorees' => $ignorees ?: null])->save();
        Journal::technique('creation.email_non_rattache', 'echec', 'E-mail reçu sans dossier correspondant ('.(EmailNonRattache::MOTIFS[$motif] ?? $motif).').');

        $this->dossiers->notifierCabinet(null, 'E-mail non rattaché à un dossier de formalisation',
            "Un e-mail reçu à l'adresse de réception n'a pu être rattaché à aucun dossier : ".Str::lcfirst(EmailNonRattache::MOTIFS[$motif] ?? $motif).'. Rattachez-le à la main ou écartez-le.',
            array_filter(['De' => trim(($ligne->de_nom ? $ligne->de_nom.' ' : '').'<'.$ligne->de.'>'), 'Objet' => $ligne->objet, 'Pièces jointes' => $stockees ? (string) count($stockees) : null]),
            Str::limit((string) $ligne->texte, 600),
            Route::has('admin.creations.emails') ? route('admin.creations.emails') : url('/admin'));

        return ['statut' => self::NON_RATTACHE, 'raison' => $motif, 'email' => $ligne];
    }

    /** Statut (Documents reçus / Réponse reçue), historique et date de dernière réponse. */
    private function appliquerReponse(DossierCreation $dossier, DossierMessage $message, ?User $par = null): void
    {
        $nbPj = count($message->pieces_jointes ?? []);
        $dossier->forceFill(['derniere_reponse_le' => now(), 'alerte_sans_reponse_le' => null])->save();
        $this->dossiers->evenement($dossier, 'reponse', $par ? 'conseiller' : 'prospect', $par,
            ($par ? 'E-mail rattaché à la main au dossier' : 'Réponse du prospect reçue par e-mail').($nbPj ? " ({$nbPj} pièce(s) jointe(s))" : ' (sans pièce jointe)').'.',
            ['message' => $message->id]);

        if (in_array($dossier->statut, self::STATUTS_AUTOMATIQUES, true)) {
            $statut = ($nbPj > 0 || $dossier->statut === 'documents_recus') ? 'documents_recus' : 'reponse_recue';
            $this->dossiers->changerStatut($dossier, $statut, 'systeme');
        }
    }

    private function notifierReponse(DossierCreation $dossier, DossierMessage $message): void
    {
        $pj = $message->pieces_jointes ?? [];
        $ignorees = $message->pieces_ignorees ?? [];
        $this->dossiers->notifierCabinet($dossier->loadMissing('conseiller'), "Réponse du prospect : {$dossier->reference}",
            'Le prospect a répondu à votre e-mail. Sa réponse et ses pièces jointes sont dans la fiche du dossier.',
            array_filter([
                'Objet' => $message->objet,
                'Pièces jointes' => $pj ? implode(', ', array_column($pj, 'nom')) : 'aucune',
                'Pièces écartées' => $ignorees ? implode(', ', array_map(fn ($i) => $i['nom'].' ('.$i['raison'].')', $ignorees)) : null,
            ]),
            Str::limit((string) $message->texte, 600));
    }

    /**
     * Range les pièces jointes autorisées dans le stockage privé ; les autres sont écartées et signalées.
     *
     * @return array{0: array<int,array{chemin:string, nom:string, taille:int, mime:?string}>, 1: array<int,array{nom:string, raison:string}>}
     */
    private function stockerPieces(EmailEntrant $email, Filesystem $disque, string $repertoire): array
    {
        $cfg = config('creation.pieces_jointes', []);
        $extensions = array_map('strtolower', $cfg['extensions'] ?? []);
        $max = (int) ($cfg['taille_max_ko'] ?? 10240) * 1024;
        $seuilIntegree = (int) ($cfg['images_integrees_min_ko'] ?? 15) * 1024;
        $limite = (int) ($cfg['max_par_message'] ?? 20);
        $stockees = [];
        $ignorees = [];

        foreach ($email->piecesJointes as $pj) {
            $nom = self::nomFichier((string) ($pj['nom'] ?? ''));
            $taille = strlen((string) $pj['contenu']);
            $ext = Str::lower(pathinfo($nom, PATHINFO_EXTENSION));
            $image = in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true) || str_starts_with((string) ($pj['mime'] ?? ''), 'image/');
            if (! empty($pj['integree']) && $image && $taille < $seuilIntegree) {
                continue; // logo de signature
            }
            $raison = match (true) {
                $taille === 0 => 'fichier vide',
                ! in_array($ext, $extensions, true) => 'type non accepté',
                $taille > $max => 'trop volumineux',
                count($stockees) >= $limite => 'trop de pièces jointes',
                default => null,
            };
            if ($raison) {
                $ignorees[] = ['nom' => $nom, 'raison' => $raison];

                continue;
            }
            $chemin = $repertoire.'/'.(count($stockees) + 1).'-'.Str::slug(pathinfo($nom, PATHINFO_FILENAME) ?: 'piece').'.'.$ext;
            $disque->put($chemin, $pj['contenu']);
            $stockees[] = ['chemin' => $chemin, 'nom' => $nom, 'taille' => $taille, 'mime' => $pj['mime'] ?? null];
        }

        return [$stockees, $ignorees];
    }

    private static function nomFichier(string $nom): string
    {
        $nom = trim(str_replace(['/', '\\', "\0"], '-', $nom));

        return mb_substr($nom !== '' ? $nom : 'piece-jointe', 0, 150);
    }

    public static function disque(): Filesystem
    {
        return Storage::disk(config('creation.pieces_jointes.disque', 'local'));
    }

    private function repertoireDossier(DossierCreation $dossier): string
    {
        return trim((string) config('creation.pieces_jointes.dossier', 'dossiers-creation'), '/').'/'.$dossier->reference.'/reponses';
    }
}
