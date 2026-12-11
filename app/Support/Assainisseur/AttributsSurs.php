<?php

namespace App\Support\Assainisseur;

use App\Support\Assainisseur;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Contrôles complémentaires des attributs (après ceux de symfony/html-sanitizer) :
 * - style : seules les déclarations sûres sont gardées (pas d'expression(),
 *   javascript:, url() externe non https…) ;
 * - src d'iframe : uniquement vers un hôte autorisé (config publications.iframes_autorises) ;
 * - src en data: : uniquement des images ;
 * - target : valeurs standard uniquement.
 */
class AttributsSurs implements AttributeSanitizerInterface
{
    /** @param list<string> $hotesIframes */
    public function __construct(private array $hotesIframes = [])
    {
    }

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style', 'src', 'poster', 'target'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return match ($attribute) {
            'style' => $this->style($value),
            'target' => in_array(strtolower(trim($value)), ['_blank', '_self', '_parent', '_top'], true) ? strtolower(trim($value)) : null,
            default => $this->source($element, $value),
        };
    }

    private function style(string $style): ?string
    {
        $garde = [];
        foreach (self::decouper($style) as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '' || ! str_contains($declaration, ':')) {
                continue;
            }
            if (Assainisseur::declarationSure($declaration)) {
                $garde[] = $declaration;
            }
        }

        return $garde ? implode('; ', $garde) : null;
    }

    /** Découpe sur « ; » hors parenthèses et guillemets (url(data:…;base64,…)). */
    public static function decouper(string $style): array
    {
        $parts = [];
        $courant = '';
        $profondeur = 0;
        $guillemet = null;
        foreach (mb_str_split($style) as $c) {
            if ($guillemet !== null) {
                $guillemet = $c === $guillemet ? null : $guillemet;
            } elseif ($c === '"' || $c === "'") {
                $guillemet = $c;
            } elseif ($c === '(') {
                $profondeur++;
            } elseif ($c === ')') {
                $profondeur = max(0, $profondeur - 1);
            } elseif ($c === ';' && $profondeur === 0) {
                $parts[] = $courant;
                $courant = '';

                continue;
            }
            $courant .= $c;
        }
        $parts[] = $courant;

        return $parts;
    }

    private function source(string $element, string $value): ?string
    {
        $value = trim($value);
        if (str_starts_with(strtolower($value), 'data:')) {
            return $element === 'img' && preg_match('#^data:image/(png|jpe?g|gif|webp|avif|svg\+xml)[;,]#i', $value) ? $value : null;
        }
        if ($element === 'iframe') {
            $hote = strtolower((string) parse_url($value, PHP_URL_HOST));
            $chemin = (string) parse_url($value, PHP_URL_PATH);
            if (! str_starts_with(strtolower($value), 'https://') || ! in_array($hote, $this->hotesIframes, true)) {
                return null;
            }
            // Google : seules les cartes intégrées.
            if ($hote === 'www.google.com' && ! str_starts_with($chemin, '/maps/embed')) {
                return null;
            }
        }

        return $value;
    }
}
