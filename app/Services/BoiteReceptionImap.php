<?php

namespace App\Services;

use App\Contracts\BoiteReception;
use App\Models\ReleveImap;
use App\Support\EmailEntrant;
use App\Support\Journal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\IMAP;
use Webklex\PHPIMAP\Message;

/**
 * Relève IMAP de la boîte de réception du cabinet (webklex/php-imap, sans
 * l'extension PHP imap). Réglages : config('creation.reception.imap'),
 * variables DCK_INBOUND_IMAP_* (docs/creation/MISE-EN-SERVICE-FORMALISATION.md).
 * Non destructive : la progression est suivie par UID (table releves_imap) ;
 * les messages ne sont ni marqués lus ni déplacés, sauf ceux pris en charge.
 */
class BoiteReceptionImap implements BoiteReception
{
    /** Options webklex : sans imap_rfc822_parse_headers (extension imap absente), lecture sans marquer lu. */
    public const OPTIONS = ['rfc822' => false, 'fetch' => IMAP::FT_PEEK, 'fetch_order' => 'asc', 'soft_fail' => true];

    private ?Client $client = null;

    private bool $dossierTraitesPret = false;

    public function __construct(private array $cfg) {}

    /** Relève active : hôte, identifiant et mot de passe renseignés. */
    public static function configuree(): bool
    {
        return self::manquants() === [];
    }

    /** Variables d'environnement encore vides pour activer la relève. */
    public static function manquants(): array
    {
        $cfg = (array) config('creation.reception.imap', []);

        return array_keys(array_filter([
            'DCK_INBOUND_IMAP_HOST' => trim((string) ($cfg['host'] ?? '')) === '',
            'DCK_INBOUND_IMAP_USERNAME' => trim((string) ($cfg['username'] ?? '')) === '',
            'DCK_INBOUND_IMAP_PASSWORD' => (string) ($cfg['password'] ?? '') === '',
        ]));
    }

    /** Test de connexion (commande formalisation:verifier) : nombre de messages non lus du dossier relevé. */
    public function tester(): array
    {
        $dossier = $this->client()->getFolderByPath($this->cfg['folder'] ?? 'INBOX');
        if (! $dossier) {
            throw new \RuntimeException('Dossier IMAP introuvable : '.($this->cfg['folder'] ?? 'INBOX'));
        }
        $cible = trim((string) ($this->cfg['folder_traites'] ?? ''));

        $infos = $dossier->examine();

        return [
            'messages' => (int) ($infos['exists'] ?? 0),
            'dossier_traites' => $cible === '' ? null : (bool) $this->client()->getFolderByPath($cible),
            'derniere_releve' => ReleveImap::where('compte', (string) ($this->cfg['username'] ?? ''))->where('dossier', (string) ($this->cfg['folder'] ?? 'INBOX'))->value('derniere_releve_le'),
        ];
    }

    private function client(): Client
    {
        if (! $this->client) {
            $manager = new ClientManager(['options' => self::OPTIONS]);
            $this->client = $manager->make([
                'host' => $this->cfg['host'],
                'port' => (int) ($this->cfg['port'] ?? 993),
                'encryption' => ($this->cfg['encryption'] ?? 'ssl') ?: false,
                'validate_cert' => (bool) ($this->cfg['validate_cert'] ?? true),
                'username' => $this->cfg['username'] ?? '',
                'password' => $this->cfg['password'] ?? '',
                'protocol' => 'imap',
                'timeout' => 30,
            ]);
            $this->client->connect();
        }

        return $this->client;
    }

    /** Échecs successifs tolérés sur un même message avant de passer au suivant. */
    private const ECHECS_MAX = 3;

    private function etat(): ReleveImap
    {
        return ReleveImap::firstOrCreate(
            ['compte' => mb_substr((string) ($this->cfg['username'] ?? ''), 0, 191), 'dossier' => mb_substr((string) ($this->cfg['folder'] ?? 'INBOX'), 0, 191)],
            ['uid_validite' => 0, 'dernier_uid' => 0]
        );
    }

    public function nouveaux(int $limite): iterable
    {
        $chemin = $this->cfg['folder'] ?? 'INBOX';
        $dossier = $this->client()->getFolderByPath($chemin);
        if (! $dossier) {
            throw new \RuntimeException('Dossier IMAP introuvable : '.$chemin);
        }
        $infos = $dossier->examine();
        $validite = (int) ($infos['uidvalidity'] ?? 0);
        $suivant = (int) ($infos['uidnext'] ?? 0);
        $etat = $this->etat();

        // Première relève (ou boîte recréée) : on part de maintenant, l'historique de la boîte n'est pas repris.
        if ($etat->uid_validite !== $validite || $etat->wasRecentlyCreated) {
            $etat->forceFill(['uid_validite' => $validite, 'dernier_uid' => max(0, $suivant - 1), 'uid_en_echec' => null, 'echecs' => 0, 'derniere_releve_le' => now()])->save();
            Journal::technique('creation.releve', 'succes', 'Relève IMAP initialisée : seuls les messages reçus à partir de maintenant seront lus.');

            return;
        }
        $etat->forceFill(['derniere_releve_le' => now()])->save();

        $requete = $dossier->query()->leaveUnread();
        $uids = collect((array) $this->client()->getConnection()->getUid()->validatedData())
            ->map(fn ($u) => (int) $u)->filter(fn ($u) => $u > $etat->dernier_uid)->sort()->values()->take($limite);
        if ($uids->isEmpty()) {
            return;
        }
        foreach ($requete->curate_messages($uids) as $message) {
            try {
                $email = self::convertir($message);
            } catch (Throwable) {
                $email = null;
            }
            yield [$email, $message];
        }
    }

    public function ranger(mixed $poignee): void
    {
        /** @var Message $poignee */
        $cible = trim((string) ($this->cfg['folder_traites'] ?? ''));
        if ($cible === '') {
            return; // laissé tel quel dans la boîte
        }
        try {
            $poignee->setFlag('Seen');
            if (! $this->dossierTraitesPret && ! $this->client()->getFolderByPath($cible)) {
                $this->client()->createFolder($cible);
            }
            $this->dossierTraitesPret = true;
            $poignee->move($cible);
        } catch (Throwable) {
            // Rangement impossible : le message reste dans la boîte, sans conséquence.
        }
    }

    public function avancer(mixed $poignee): void
    {
        /** @var Message $poignee */
        $etat = $this->etat();
        $uid = (int) $poignee->getUid();
        if ($uid > $etat->dernier_uid) {
            $etat->forceFill(['dernier_uid' => $uid, 'uid_en_echec' => null, 'echecs' => 0])->save();
        }
    }

    public function echec(mixed $poignee): bool
    {
        /** @var Message $poignee */
        $etat = $this->etat();
        $uid = (int) $poignee->getUid();
        $echecs = $etat->uid_en_echec === $uid ? $etat->echecs + 1 : 1;
        $etat->forceFill(['uid_en_echec' => $uid, 'echecs' => min(255, $echecs)])->save();

        return $echecs >= self::ECHECS_MAX;
    }

    public function __destruct()
    {
        try {
            $this->client?->disconnect();
        } catch (Throwable) {
        }
    }

    /** Message webklex vers la forme commune (public pour les tests sur un message brut). */
    public static function convertir(Message $m): EmailEntrant
    {
        $de = $m->getFrom()->first();
        $date = $m->getDate()->first();
        $pieces = [];
        foreach ($m->getAttachments() as $pj) {
            $pieces[] = [
                'nom' => self::decoder((string) ($pj->getName() ?: $pj->getFilename() ?: 'piece-jointe')),
                'mime' => $pj->getContentType() ? Str::before((string) $pj->getContentType(), ';') : null,
                'contenu' => (string) $pj->getContent(),
                'integree' => Str::lower((string) $pj->getDisposition()) === 'inline',
            ];
        }
        $inReplyTo = EmailEntrant::idsMessage((string) $m->getInReplyTo())[0] ?? null;

        return new EmailEntrant(
            messageId: EmailEntrant::idsMessage((string) $m->getMessageId())[0] ?? '',
            de: Str::lower((string) ($de->mail ?? '')),
            deNom: ($nom = self::decoder((string) ($de->personal ?? ''))) !== '' ? mb_substr($nom, 0, 190) : null,
            a: mb_substr((string) $m->getTo(), 0, 255),
            objet: mb_substr(trim(self::decoder((string) $m->getSubject())), 0, 500),
            texte: $m->hasTextBody() ? $m->getTextBody() : '',
            html: $m->hasHTMLBody() ? $m->getHTMLBody() : '',
            inReplyTo: $inReplyTo,
            references: array_values(array_diff(EmailEntrant::idsMessage($m->getReferences()->all()), [$inReplyTo])),
            date: $date ? Carbon::instance($date) : null,
            entetes: self::entetes((string) ($m->getHeader()?->raw ?? '')),
            piecesJointes: $pieces,
        );
    }

    /** Décode un en-tête encodé (=?UTF-8?Q?…?=) s'il ne l'a pas déjà été. */
    private static function decoder(string $valeur): string
    {
        if (! str_contains($valeur, '=?')) {
            return $valeur;
        }
        $decode = mb_decode_mimeheader($valeur);

        return $decode !== '' ? $decode : $valeur;
    }

    /** En-têtes utiles au tri (réponse automatique, avis de non-remise), noms en minuscules. */
    public static function entetes(string $brut): array
    {
        $brut = preg_replace("/\r?\n[ \t]+/", ' ', $brut) ?? '';
        $utiles = ['auto-submitted', 'x-autoreply', 'x-autorespond', 'precedence', 'content-type', 'x-failed-recipients'];
        $entetes = [];
        foreach (preg_split("/\r?\n/", $brut) ?: [] as $ligne) {
            if (preg_match('/^([A-Za-z0-9-]+)\s*:\s*(.*)$/', $ligne, $m) && in_array($nom = Str::lower($m[1]), $utiles, true)) {
                $entetes[$nom] ??= trim($m[2]);
            }
        }

        return $entetes;
    }
}
