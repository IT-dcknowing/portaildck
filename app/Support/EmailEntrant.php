<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

/**
 * E-mail reçu, quelle que soit sa provenance (relève IMAP ou webhook d'un
 * fournisseur) : forme commune traitée par App\Services\ReponsesEntrantes.
 */
final class EmailEntrant
{
    /**
     * @param  string  $messageId  Message-ID sans chevrons ('' s'il est absent)
     * @param  string[]  $references  Message-ID cités (In-Reply-To exclu), sans chevrons
     * @param  array<string,string>  $entetes  en-têtes utiles, noms en minuscules
     * @param  array<int,array{nom:string, mime:?string, contenu:string, integree:bool}>  $piecesJointes
     */
    public function __construct(
        public string $messageId,
        public string $de,
        public ?string $deNom,
        public string $a,
        public string $objet,
        public string $texte,
        public string $html,
        public ?string $inReplyTo,
        public array $references,
        public ?Carbon $date,
        public array $entetes = [],
        public array $piecesJointes = [],
    ) {}

    /**
     * Format simple et documenté du webhook (docs/creation/reception-emails.md) :
     * from, to, subject, text, html, message_id, in_reply_to, references, date,
     * headers (objet nom => valeur), attachments [{filename, content_type, content (base64)}].
     *
     * @param  array<int,array{nom:string, mime:?string, contenu:string, integree?:bool}>  $fichiers  pièces déjà lues (multipart)
     */
    public static function depuisTableau(array $d, array $fichiers = []): self
    {
        [$email, $nom] = self::adresse((string) ($d['from'] ?? ''));
        $entetes = [];
        foreach ((array) ($d['headers'] ?? []) as $k => $v) {
            if (is_string($k) && (is_string($v) || is_numeric($v))) {
                $entetes[Str::lower(trim($k))] = (string) $v;
            }
        }
        if (isset($d['auto_submitted']) && is_string($d['auto_submitted'])) {
            $entetes['auto-submitted'] = $d['auto_submitted'];
        }

        $pieces = $fichiers;
        foreach ((array) ($d['attachments'] ?? []) as $pj) {
            if (! is_array($pj) || ! isset($pj['content']) || ! is_string($pj['content'])) {
                continue;
            }
            $contenu = base64_decode($pj['content'], true);
            if ($contenu === false) {
                continue;
            }
            $pieces[] = [
                'nom' => (string) ($pj['filename'] ?? $pj['name'] ?? 'piece-jointe'),
                'mime' => isset($pj['content_type']) ? (string) $pj['content_type'] : null,
                'contenu' => $contenu,
                'integree' => (bool) ($pj['inline'] ?? false),
            ];
        }

        $inReplyTo = self::idsMessage($d['in_reply_to'] ?? null)[0] ?? null;

        return new self(
            messageId: self::idsMessage($d['message_id'] ?? null)[0] ?? '',
            de: $email,
            deNom: $nom,
            a: mb_substr(is_array($d['to'] ?? null) ? implode(', ', $d['to']) : (string) ($d['to'] ?? ''), 0, 255),
            objet: mb_substr(trim((string) ($d['subject'] ?? '')), 0, 500),
            texte: (string) ($d['text'] ?? ''),
            html: (string) ($d['html'] ?? ''),
            inReplyTo: $inReplyTo,
            references: array_values(array_diff(self::idsMessage($d['references'] ?? null), [$inReplyTo])),
            date: self::date($d['date'] ?? null),
            entetes: $entetes,
            piecesJointes: $pieces,
        );
    }

    /** « <a@b> <c@d> », tableau ou valeur seule : liste des Message-ID sans chevrons. */
    public static function idsMessage(mixed $valeur): array
    {
        $brut = is_array($valeur) ? implode(' ', array_filter($valeur, 'is_string')) : (string) $valeur;
        if (preg_match_all('/<([^<>\s]+)>/', $brut, $m)) {
            $ids = $m[1];
        } else {
            $ids = preg_split('/[\s,]+/', trim($brut), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($id) => mb_substr(Str::lower(trim($id, " <>\t\r\n")), 0, 255),
            $ids
        ))));
    }

    /** « Awa Koné <awa@exemple.ci> » : [adresse en minuscules, nom]. */
    public static function adresse(string $brut): array
    {
        $brut = trim($brut);
        if (preg_match('/^(.*)<([^<>]+)>\s*$/', $brut, $m)) {
            $nom = trim($m[1], " \"'");

            return [Str::lower(trim($m[2])), $nom !== '' ? mb_substr($nom, 0, 190) : null];
        }

        return [Str::lower($brut), null];
    }

    public static function date(mixed $valeur): ?Carbon
    {
        if (! is_string($valeur) || trim($valeur) === '') {
            return null;
        }
        try {
            return Carbon::parse($valeur);
        } catch (Throwable) {
            return null;
        }
    }

    public function entete(string $nom): ?string
    {
        return $this->entetes[Str::lower($nom)] ?? null;
    }

    /** Message-ID, ou empreinte stable du contenu s'il manque (pour ne jamais traiter deux fois le même message). */
    public function identifiant(): string
    {
        if ($this->messageId !== '') {
            return $this->messageId;
        }

        return sha1($this->de.'|'.$this->objet.'|'.$this->date?->toIso8601String().'|'.$this->texte.'|'.$this->html).'@sans-message-id';
    }

    /** Tous les Message-ID auxquels ce message répond (In-Reply-To d'abord). */
    public function idsCites(): array
    {
        return array_values(array_unique(array_filter(array_merge([$this->inReplyTo], $this->references))));
    }

    /** Réponse automatique (absence, accusé de lecture…) : ignorée. */
    public function estReponseAutomatique(): bool
    {
        $auto = Str::lower((string) $this->entete('auto-submitted'));
        if ($auto !== '' && $auto !== 'no') {
            return true;
        }
        if ($this->entete('x-autoreply') !== null || $this->entete('x-autorespond') !== null) {
            return true;
        }
        if (in_array(Str::lower(trim((string) $this->entete('precedence'))), ['bulk', 'junk', 'auto_reply', 'list'], true)) {
            return true;
        }

        return (bool) preg_match('/^\s*(r[ée]ponse automatique|automatic reply|auto(matic)?[- ]?reply|out of (the )?office|absence|absent|auto\s*:)/iu', $this->objet);
    }

    /** Avis de non-remise renvoyé par un serveur de messagerie. */
    public function estAvisNonRemise(): bool
    {
        if (preg_match('/^(mailer-daemon|postmaster)@/i', $this->de)) {
            return true;
        }

        return (bool) preg_match('/^\s*(undeliver(ed|able)|delivery status notification|mail delivery failed|non remis|returned mail|échec de la remise)/iu', $this->objet);
    }

    /** Texte du message : texte brut, ou HTML converti en texte. */
    public function texteLisible(): string
    {
        $texte = trim(str_replace(["\r\n", "\r"], "\n", $this->texte));
        if ($texte === '' && trim($this->html) !== '') {
            $texte = self::htmlEnTexte($this->html);
        }

        return mb_substr(preg_replace("/\n{3,}/", "\n\n", $texte) ?? '', 0, 100000);
    }

    public static function htmlEnTexte(string $html): string
    {
        $html = preg_replace('#<(style|script|head)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<blockquote\b[^>]*>#i', "\n<blockquote>", $html) ?? '';
        $html = preg_replace('#<br\s*/?>#i', "\n", $html) ?? '';
        $html = preg_replace('#</(p|h[1-6])>#i', "\n\n", $html) ?? '';
        $html = preg_replace('#</(div|li|tr|blockquote)>#i', "\n", $html) ?? '';
        $texte = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texte = preg_replace("/[ \t\x{00A0}]+/u", ' ', $texte) ?? '';
        $lignes = array_map('trim', explode("\n", $texte));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lignes)) ?? '');
    }

    /**
     * Retire la citation de l'ancien message (« Le … a écrit : », « De : … »,
     * lignes « > ») pour ne garder que la réponse. Le texte complet est conservé à part.
     */
    public static function sansCitation(string $texte): string
    {
        $lignes = explode("\n", $texte);
        $gardees = [];
        foreach ($lignes as $i => $ligne) {
            $l = trim($ligne);
            $suivante = trim($lignes[$i + 1] ?? '');
            if (preg_match('/^(le|on)\s.+(a écrit|wrote)\s?:?$/iu', $l)
                || (preg_match('/^(le|on)\s.+$/iu', $l) && preg_match('/(a écrit|wrote)\s?:$/iu', $suivante))
                || preg_match('/^-{2,}\s*(original message|message d.origine|message transféré|forwarded message)/iu', $l)
                || preg_match('/^_{10,}$/', $l)
                || (preg_match('/^(de|from)\s?:\s?.+/iu', $l) && preg_match('/^(envoyé|sent|date|à|to)\s?:/iu', $suivante))) {
                break;
            }
            if (str_starts_with($l, '>')) {
                continue;
            }
            $gardees[] = rtrim($ligne);
        }
        $resultat = trim(implode("\n", $gardees));

        return $resultat !== '' ? $resultat : trim($texte);
    }
}
