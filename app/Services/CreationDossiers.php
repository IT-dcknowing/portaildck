<?php

namespace App\Services;

use App\Mail\AlerteCabinetMail;
use App\Mail\DossierCreationMail;
use App\Models\DossierCreation;
use App\Models\DossierEvenement;
use App\Models\DossierMessage;
use App\Models\User;
use App\Support\Journal;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Throwable;

/**
 * Suivi par e-mail des demandes de formalisation (docs/creation/automatisation-formalisation.md).
 *
 *  1. ouvrir()                     : dossier créé silencieusement à la soumission du formulaire ;
 *  2. envoyerConfirmationsDues()   : e-mail de confirmation 5 minutes après (commande planifiée,
 *                                    verrou atomique : jamais deux envois) ;
 *  3. App\Services\ReponsesEntrantes : réponses du prospect rattachées au dossier ;
 *  4. demanderPieces(), changerStatut()… : actions du cabinet depuis l'administration.
 */
class CreationDossiers
{
    /** Durée après laquelle un verrou d'envoi abandonné (processus interrompu) est repris. */
    private const VERROU_MINUTES = 10;

    /** Formes reçues des anciens formulaires et des devis, ramenées aux formes du parcours. */
    private const FORMES_EQUIVALENTES = ['snc' => 'autre', 'ong' => 'autre', 'entreprise individuelle' => 'ei', 'sarl unipersonnelle' => 'sarlu'];

    // ── Prestations concernées ───────────────────────────────────────

    /** Prestation suivie par e-mail pour un formulaire du portail (type FormSubmission), ou null. */
    public static function prestationDuFormulaire(string $type): ?string
    {
        foreach (config('creation.prestations', []) as $cle => $p) {
            if (($p['actif'] ?? false) && in_array($type, $p['formulaires'] ?? [], true)) {
                return $cle;
            }
        }

        return null;
    }

    /** Prestation suivie par e-mail pour une demande de devis (identifiant ou libellé de l'offre), ou null. */
    public static function prestationDuDevis(array $devis): ?string
    {
        foreach (config('creation.prestations', []) as $cle => $p) {
            if (! ($p['actif'] ?? false)) {
                continue;
            }
            if (in_array($devis['offre_id'] ?? null, $p['offres'] ?? [], true)) {
                return $cle;
            }
            if (! empty($p['motif_offre']) && preg_match($p['motif_offre'], (string) ($devis['offre'] ?? ''))) {
                return $cle;
            }
        }

        return null;
    }

    public static function normaliserForme(?string $forme): string
    {
        $f = Str::lower(trim((string) $forme));
        $f = self::FORMES_EQUIVALENTES[$f] ?? $f;

        return array_key_exists($f, config('creation.formes', [])) ? $f : 'autre';
    }

    /** Documents d'une forme : communs + propres à la forme ; $par = 'client' pour ceux à demander au prospect. */
    public static function piecesPour(string $forme, ?string $par = null): array
    {
        $base = config('creation.alias_formes.'.$forme, $forme);
        $liste = array_merge(config('creation.pieces_communes', []), config('creation.pieces_par_forme.'.$base, []));
        if ($par) {
            $liste = array_filter($liste, fn ($p) => ($p['par'] ?? 'client') === $par);
        }

        return array_values($liste);
    }

    /** Adresse où le prospect répond (Reply-To), affichée en clair dans l'e-mail. */
    public static function adresseReception(): string
    {
        return (string) (config('creation.confirmation.reply_to') ?: config('dck.contact_email', 'infos@dc-knowing.com'));
    }

    // ── 1. Ouverture silencieuse du dossier ──────────────────────────

    /**
     * Crée le dossier d'une demande (aucun e-mail : la confirmation part plus tard).
     * N'échoue jamais : en cas d'erreur, null et journal technique.
     *
     * @param  array{forme:?string, client_nom:string, client_email:string, client_telephone?:?string,
     *               denomination?:?string, formulaire?:array, source?:string, devis_reference?:?string, demande_id?:?int}  $d
     */
    public function ouvrir(string $prestation, array $d): ?DossierCreation
    {
        try {
            $dossier = DB::transaction(function () use ($prestation, $d) {
                $dossier = DossierCreation::create([
                    'reference' => DossierCreation::prochaineReference(),
                    'prestation' => $prestation,
                    'source' => $d['source'] ?? 'formulaire',
                    'devis_reference' => isset($d['devis_reference']) ? mb_substr((string) $d['devis_reference'], 0, 50) : null,
                    'demande_id' => $d['demande_id'] ?? null,
                    'forme' => self::normaliserForme($d['forme'] ?? null),
                    'denomination' => filled($d['denomination'] ?? null) ? mb_substr((string) $d['denomination'], 0, 255) : null,
                    'client_nom' => mb_substr((string) $d['client_nom'], 0, 255),
                    'client_email' => Str::lower(trim((string) $d['client_email'])),
                    'client_telephone' => filled($d['client_telephone'] ?? null) ? mb_substr((string) $d['client_telephone'], 0, 30) : null,
                    'formulaire' => $d['formulaire'] ?? null,
                    'conseiller_id' => $this->conseillerParDefaut()?->id,
                    'statut' => 'nouvelle',
                    'confirmation_prevue_le' => now()->addMinutes(max(0, (int) config('creation.confirmation.delai_minutes', 5))),
                ]);
                $this->evenement($dossier, 'statut', 'systeme', null, 'Nouvelle demande reçue ('.($dossier->source === 'devis' ? 'devis' : 'formulaire').').', [], null, 'nouvelle');

                return $dossier;
            });
            Journal::formulaire('creation_dossier', 'succes', $dossier->reference);

            return $dossier;
        } catch (Throwable $e) {
            Journal::technique('creation.dossier', 'erreur', 'Dossier de suivi non ouvert après une demande de formalisation : '.class_basename($e));

            return null;
        }
    }

    /** Accusé de réception habituel, envoyé seulement si le dossier n'a pas pu être ouvert ; n'échoue jamais. */
    public static function accuseDeRepli(string $type, string $email, ?string $nom, array $resume): void
    {
        try {
            Mail::to($email, $nom)->send(new \App\Mail\ClientConfirmationMail($type, $nom, $resume));
        } catch (Throwable $e) {
            Journal::technique('creation.accuse_repli', 'erreur', 'Accusé de réception de repli impossible : '.class_basename($e));
        }
    }

    /** Conseiller par défaut : compte administrateur désigné par DCK_CREATION_CONSEILLER. */
    public function conseillerParDefaut(): ?User
    {
        $email = Str::lower(trim((string) config('creation.conseiller_defaut', '')));

        return $email === '' ? null : User::where('email', $email)->where('role', 'admin')->first();
    }

    // ── 2. E-mail de confirmation différé ────────────────────────────

    /**
     * Envoie les confirmations arrivées à échéance (appelé chaque minute par le planificateur).
     *
     * @return array{envoyes:int, echecs:int}
     */
    public function envoyerConfirmationsDues(int $limite = 50): array
    {
        $bilan = ['envoyes' => 0, 'echecs' => 0];
        $ids = DossierCreation::query()
            ->whereNull('confirmation_envoyee_le')
            ->where('confirmation_prevue_le', '<=', now())
            ->where('confirmation_tentatives', '<', (int) config('creation.confirmation.tentatives_max', 5))
            ->whereNotIn('statut', config('creation.statuts_termines', []))
            ->where(fn ($q) => $q->whereNull('confirmation_verrou_le')->orWhere('confirmation_verrou_le', '<', now()->subMinutes(self::VERROU_MINUTES)))
            ->orderBy('confirmation_prevue_le')->limit($limite)->pluck('id');

        foreach ($ids as $id) {
            $resultat = $this->envoyerConfirmation($id);
            if ($resultat === true) {
                $bilan['envoyes']++;
            } elseif ($resultat === false) {
                $bilan['echecs']++;
            }
        }

        return $bilan;
    }

    /**
     * Prend le verrou d'envoi (UPDATE conditionnel : un seul processus gagne), envoie,
     * enregistre. true : envoyé ; false : échec ; null : déjà envoyé ou pris par un autre processus.
     * $renvoi : envoi manuel depuis l'administration (même si une confirmation est déjà partie).
     */
    public function envoyerConfirmation(int $dossierId, ?User $par = null, bool $renvoi = false): ?bool
    {
        $jeton = Str::random(40);
        $requete = DossierCreation::whereKey($dossierId)
            ->where(fn ($q) => $q->whereNull('confirmation_verrou_le')->orWhere('confirmation_verrou_le', '<', now()->subMinutes(self::VERROU_MINUTES)));
        if (! $renvoi) {
            $requete->whereNull('confirmation_envoyee_le');
        }
        if ($requete->update(['confirmation_verrou' => $jeton, 'confirmation_verrou_le' => now()]) !== 1) {
            return null;
        }

        $dossier = DossierCreation::with('conseiller')->findOrFail($dossierId);
        if ($dossier->confirmation_verrou !== $jeton) {
            return null;
        }

        try {
            $message = $this->envoyerAuProspect($dossier, 'confirmation', [], $par);
        } catch (Throwable $e) {
            $this->echecConfirmation($dossier, $e, $renvoi);

            return false;
        }

        $premiere = ! $dossier->confirmation_envoyee_le;
        $dossier->forceFill([
            'confirmation_envoyee_le' => $dossier->confirmation_envoyee_le ?? now(),
            'confirmation_erreur' => null,
            'confirmation_verrou' => null,
            'confirmation_verrou_le' => null,
        ])->save();

        $acteur = $par ? 'conseiller' : 'systeme';
        if ($premiere && in_array($dossier->statut, ['nouvelle', 'confirmation_envoyee'], true)) {
            $this->changerStatut($dossier, 'confirmation_envoyee', $acteur, $par, 'Email de confirmation envoyé au prospect (documents et questions selon la forme).', ['message_id' => $message->message_id]);
            $this->mettreEnAttente($dossier, $acteur, $par);
        } else {
            $this->evenement($dossier, 'email', $acteur, $par, $renvoi ? 'Email de confirmation renvoyé au prospect.' : 'Email de confirmation envoyé au prospect.', ['message_id' => $message->message_id]);
        }
        if ($par) {
            Journal::admin('creation.confirmation_renvoyee', $this->cible($dossier));
        }

        return true;
    }

    private function echecConfirmation(DossierCreation $dossier, Throwable $e, bool $renvoi): void
    {
        $max = (int) config('creation.confirmation.tentatives_max', 5);
        $tentatives = $renvoi ? $dossier->confirmation_tentatives : $dossier->confirmation_tentatives + 1;
        $erreur = mb_substr(class_basename($e).' : '.$e->getMessage(), 0, 255);
        $dossier->forceFill([
            'confirmation_tentatives' => $tentatives,
            'confirmation_erreur' => $erreur,
            'confirmation_verrou' => null,
            'confirmation_verrou_le' => null,
            // Nouvel essai après un délai croissant (5, 10, 15… minutes).
            'confirmation_prevue_le' => $renvoi ? $dossier->confirmation_prevue_le : now()->addMinutes(5 * $tentatives),
        ])->save();
        $this->evenement($dossier, 'email', 'systeme', null, "Échec d'envoi de l'email de confirmation".($renvoi ? ' (renvoi manuel)' : " (tentative {$tentatives} sur {$max})").'.', ['erreur' => class_basename($e)]);
        Journal::technique('creation.confirmation', 'erreur', "Échec d'envoi de la confirmation {$dossier->reference} : ".class_basename($e));

        if (! $renvoi && $tentatives >= $max && ! $dossier->confirmation_alerte_le) {
            $dossier->forceFill(['confirmation_alerte_le' => now()])->save();
            $this->notifierCabinet($dossier, "Échec d'envoi de la confirmation {$dossier->reference}",
                "L'email de confirmation n'a pas pu être envoyé au prospect après {$max} tentatives. Vérifiez son adresse et la configuration de la messagerie, puis renvoyez-le depuis la fiche du dossier.",
                ['Dernière erreur' => $erreur]);
        }
    }

    /**
     * Envoie un e-mail au prospect avec un Message-ID connu (rattachement des réponses
     * par In-Reply-To / References) et l'enregistre dans le fil du dossier.
     *
     * @throws Throwable si l'envoi échoue
     */
    public function envoyerAuProspect(DossierCreation $dossier, string $type, array $donnees = [], ?User $par = null): DossierMessage
    {
        $messageId = self::nouveauMessageId($dossier);
        $fil = $dossier->messages()->whereNotNull('message_id')->where('message_id', 'not like', '%@sans-message-id')
            ->reorder()->orderByDesc('date_message')->orderByDesc('id')->limit(10)->pluck('message_id')->reverse()->values()->all();
        $mail = new DossierCreationMail($dossier, $type, $donnees, $messageId, $fil);

        $envoi = Mail::to($dossier->client_email, $dossier->client_nom);
        if (config('creation.confirmation.copie_cabinet', true) && strcasecmp(self::adresseReception(), $dossier->client_email) !== 0) {
            $envoi->bcc(self::adresseReception());
        }
        $envoye = $envoi->send($mail);
        $idReel = $envoye?->getMessageId() ? trim($envoye->getMessageId(), '<>') : $messageId;

        return $dossier->messages()->create([
            'sens' => 'sortant',
            'type' => $type,
            'canal' => 'smtp',
            'message_id' => Str::lower($idReel),
            'in_reply_to' => $fil ? end($fil) : null,
            'de' => Str::lower((string) config('mail.from.address')),
            'a' => $dossier->client_email,
            'objet' => $mail->objet(),
            'texte' => $type === 'pieces_manquantes' ? trim(implode("\n", array_map(fn ($p) => '- '.$p, $donnees['pieces'] ?? []))."\n\n".($donnees['message'] ?? '')) : null,
            'user_id' => $par?->id,
            'date_message' => now(),
            'lu_le' => now(),
        ]);
    }

    public static function nouveauMessageId(DossierCreation $dossier): string
    {
        $domaine = Str::after((string) config('mail.from.address'), '@');
        if ($domaine === '' || ! str_contains($domaine, '.')) {
            $domaine = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'dc-knowing.com';
        }

        return Str::lower($dossier->reference).'.'.Str::lower(Str::random(16)).'@'.Str::lower($domaine);
    }

    // ── Actions du cabinet ───────────────────────────────────────────

    /**
     * « Demander des pièces manquantes » : e-mail au prospect (éléments cochés et message),
     * même adresse de réponse et référence dans l'objet ; le dossier repasse en attente.
     *
     * @param  string[]  $libelles
     */
    public function demanderPieces(DossierCreation $dossier, array $libelles, ?string $message, User $par): DossierMessage
    {
        $libelles = array_values(array_filter(array_map('trim', $libelles)));
        if (! $libelles && trim((string) $message) === '') {
            throw new DomainException('Cochez au moins un élément manquant ou écrivez un message.');
        }
        try {
            $envoi = $this->envoyerAuProspect($dossier->loadMissing('conseiller'), 'pieces_manquantes', ['pieces' => $libelles, 'message' => trim((string) $message) ?: null], $par);
        } catch (Throwable $e) {
            Journal::technique('creation.pieces_manquantes', 'erreur', "Échec d'envoi de la demande de pièces {$dossier->reference} : ".class_basename($e));

            throw new DomainException("L'e-mail n'a pas pu être envoyé (".class_basename($e).'). Réessayez dans quelques minutes.');
        }
        $this->evenement($dossier, 'email', 'conseiller', $par, 'Demande de pièces manquantes envoyée au prospect ('.count($libelles).' élément(s)).', ['message_id' => $envoi->message_id]);
        $this->mettreEnAttente($dossier, 'conseiller', $par);
        Journal::admin('creation.pieces_manquantes', $this->cible($dossier), 'succes', count($libelles).' élément(s) demandé(s)');

        return $envoi;
    }

    /** Le dossier attend une réponse du prospect (après une confirmation ou une demande de pièces). */
    public function mettreEnAttente(DossierCreation $dossier, string $acteur = 'systeme', ?User $par = null): void
    {
        $dossier->forceFill(['attente_depuis_le' => now(), 'alerte_sans_reponse_le' => null])->save();
        if (! $dossier->estTermine()) {
            $this->changerStatut($dossier, 'attente_reponse', $acteur, $par);
        }
    }

    /**
     * Change le statut et l'enregistre dans l'historique.
     *
     * @throws DomainException statut inconnu
     */
    public function changerStatut(DossierCreation $dossier, string $statut, string $acteur = 'conseiller', ?User $user = null, ?string $message = null, array $details = []): DossierCreation
    {
        if (! array_key_exists($statut, config('creation.statuts', []))) {
            throw new DomainException("Statut inconnu : {$statut}.");
        }
        $avant = $dossier->statut;
        if ($avant === $statut) {
            return $dossier;
        }
        $dossier->forceFill(['statut' => $statut])->save();
        $this->evenement($dossier, 'statut', $acteur, $user, $message ?? config('creation.statuts.'.$statut), $details, $avant, $statut);
        if ($acteur === 'conseiller') {
            Journal::admin('creation.statut', $this->cible($dossier), 'succes', $avant.' → '.$statut);
        }

        return $dossier;
    }

    public function attribuerConseiller(DossierCreation $dossier, ?User $conseiller, User $par): void
    {
        if ((int) $dossier->conseiller_id === (int) $conseiller?->id) {
            return;
        }
        $dossier->forceFill(['conseiller_id' => $conseiller?->id])->save();
        $this->evenement($dossier, 'conseiller', 'conseiller', $par, $conseiller ? 'Conseiller attribué : '.($conseiller->name ?: $conseiller->email).'.' : 'Conseiller retiré.');
        Journal::admin('creation.conseiller', $this->cible($dossier));
    }

    /** Documents attendus cochés « reçus » par le cabinet (simple aide-mémoire). */
    public function cocherPieces(DossierCreation $dossier, array $cles, User $par): void
    {
        $connues = array_column(self::piecesPour($dossier->forme, 'client'), 'cle');
        $cles = array_values(array_intersect($connues, $cles));
        $dossier->forceFill(['pieces_recues' => $cles])->save();
        $this->evenement($dossier, 'pieces', 'conseiller', $par, 'Documents reçus cochés : '.count($cles).' sur '.count($connues).'.');
        Journal::admin('creation.pieces', $this->cible($dossier));
    }

    // ── Prospect sans réponse ────────────────────────────────────────

    /** Prévient le cabinet (une fois) des dossiers en attente de réponse depuis N jours. Aucun e-mail au prospect. */
    public function alerterSansReponse(): int
    {
        $jours = (int) config('creation.alerte_sans_reponse_jours', 5);
        if ($jours <= 0) {
            return 0;
        }
        $dossiers = DossierCreation::with('conseiller')->where('statut', 'attente_reponse')
            ->whereNull('alerte_sans_reponse_le')
            ->where('attente_depuis_le', '<=', now()->subDays($jours))->limit(100)->get();
        foreach ($dossiers as $dossier) {
            $dossier->forceFill(['alerte_sans_reponse_le' => now()])->save();
            $this->evenement($dossier, 'alerte', 'systeme', null, "Aucune réponse du prospect depuis {$jours} jours : cabinet prévenu.");
            $this->notifierCabinet($dossier, "Sans réponse depuis {$jours} jours : {$dossier->reference}",
                "Le prospect n'a pas répondu depuis {$jours} jours. Vous pouvez le relancer par téléphone ou lui demander les pièces manquantes depuis la fiche du dossier.");
        }

        return $dossiers->count();
    }

    // ── Historique, notifications ────────────────────────────────────

    public function evenement(DossierCreation $dossier, string $type, string $acteur = 'systeme', ?User $user = null, ?string $message = null, array $details = [], ?string $avant = null, ?string $apres = null): DossierEvenement
    {
        return $dossier->evenements()->create([
            'type' => $type, 'acteur' => $acteur, 'user_id' => $user?->id,
            'statut_avant' => $avant, 'statut_apres' => $apres,
            'message' => $message, 'details' => $details ?: null, 'created_at' => now(),
        ]);
    }

    /** Prévient le conseiller du dossier (ou l'équipe s'il n'y en a pas) ; n'échoue jamais. */
    public function notifierCabinet(?DossierCreation $dossier, string $sujet, string $texte, array $lignes = [], ?string $extrait = null, ?string $lien = null): void
    {
        $dest = $dossier?->conseiller?->email ? [$dossier->conseiller->email] : (array) config('dck.notify_recipients', []);
        if (! $dest) {
            return;
        }
        if ($dossier) {
            $lignes = ['Dossier' => $dossier->reference, 'Prospect' => $dossier->client_nom, 'Forme' => $dossier->libelleForme(), 'Statut' => $dossier->libelleStatut()] + $lignes;
            $lien ??= Route::has('admin.creations.show') ? route('admin.creations.show', $dossier) : url('/admin');
        }
        try {
            Mail::to($dest)->send(new AlerteCabinetMail($sujet, $texte, $lignes, $lien, extrait: $extrait));
        } catch (Throwable $e) {
            Journal::technique('creation.notification', 'erreur', 'Notification au cabinet impossible'.($dossier ? ' pour '.$dossier->reference : '').' : '.class_basename($e));
        }
    }

    private function cible(DossierCreation $dossier): array
    {
        return ['type' => 'DossierCreation', 'id' => $dossier->id, 'libelle' => $dossier->reference];
    }
}
