<?php

namespace App\Services;

use App\Contracts\BoiteReception;
use App\Support\EmailEntrant;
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
 * variables DCK_INBOUND_IMAP_* (docs/creation/reception-emails.md).
 */
class BoiteReceptionImap implements BoiteReception
{
    /** Options webklex : sans imap_rfc822_parse_headers (extension imap absente), lecture sans marquer lu. */
    public const OPTIONS = ['rfc822' => false, 'fetch' => IMAP::FT_PEEK, 'fetch_order' => 'asc', 'soft_fail' => true];

    private ?Client $client = null;

    private bool $dossierTraitesPret = false;

    public function __construct(private array $cfg) {}

    public static function configuree(): bool
    {
        return trim((string) config('creation.reception.imap.host', '')) !== '';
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

    public function nonLus(int $limite): iterable
    {
        $dossier = $this->client()->getFolderByPath($this->cfg['folder'] ?? 'INBOX');
        if (! $dossier) {
            throw new \RuntimeException('Dossier IMAP introuvable : '.($this->cfg['folder'] ?? 'INBOX'));
        }
        $messages = $dossier->query()->unseen()->leaveUnread()->setFetchOrderAsc()->limit($limite)->get();
        foreach ($messages as $message) {
            try {
                $email = self::convertir($message);
            } catch (Throwable) {
                $email = null;
            }
            yield [$email, $message];
        }
    }

    public function archiver(mixed $poignee): void
    {
        /** @var Message $poignee */
        $poignee->setFlag('Seen');
        $cible = trim((string) ($this->cfg['folder_traites'] ?? ''));
        if ($cible === '') {
            return;
        }
        try {
            if (! $this->dossierTraitesPret && ! $this->client()->getFolderByPath($cible)) {
                $this->client()->createFolder($cible);
            }
            $this->dossierTraitesPret = true;
            $poignee->move($cible);
        } catch (Throwable) {
            // Rangement impossible : le message reste lu dans la boîte, sans conséquence.
        }
    }

    public function marquerLu(mixed $poignee): void
    {
        /** @var Message $poignee */
        $poignee->setFlag('Seen');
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
