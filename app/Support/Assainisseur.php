<?php

namespace App\Support;

use App\Support\Assainisseur\AttributsSurs;
use Sabberworm\CSS\CSSList\AtRuleBlockList;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\CSSList\KeyFrame;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parser;
use Sabberworm\CSS\RuleSet\AtRuleSet;
use Sabberworm\CSS\RuleSet\DeclarationBlock;
use Sabberworm\CSS\Settings;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Throwable;

/**
 * Assainissement du HTML et du CSS collés dans le back-office (articles, actualités).
 *
 * HTML : liste blanche d'éléments et d'attributs (symfony/html-sanitizer).
 * Sont supprimés : script, style (repris dans le CSS isolé), iframe hors liste
 * blanche, object, embed, formulaires, meta, base, link, attributs on*, URLs
 * javascript:, vbscript:, data: (hors images), déclarations style dangereuses.
 *
 * CSS : analysé (sabberworm/php-css-parser), chaque sélecteur est préfixé par le
 * conteneur de la publication (ex. .dk-pub-12), y compris dans @media / @supports ;
 * @import, @charset, @namespace, @page, expression(), javascript:, behavior et les
 * url() vers autre chose que https:, un chemin du site ou data:image sont retirés.
 */
class Assainisseur
{
    /** Éléments conservés et leurs attributs propres (en plus des attributs globaux). */
    private const ELEMENTS = [
        'p' => [], 'br' => [], 'hr' => [], 'wbr' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'div' => [], 'span' => [], 'section' => [], 'article' => [], 'aside' => [],
        'header' => [], 'footer' => [], 'nav' => [], 'main' => [], 'address' => [],
        'figure' => [], 'figcaption' => [],
        'blockquote' => ['cite'], 'q' => ['cite'], 'cite' => [],
        'pre' => [], 'code' => [], 'kbd' => [], 'samp' => [], 'var' => [],
        'abbr' => [], 'dfn' => [], 'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [], 's' => [],
        'small' => [], 'mark' => [], 'sub' => [], 'sup' => [], 'bdi' => [], 'bdo' => [],
        'del' => ['cite', 'datetime'], 'ins' => ['cite', 'datetime'],
        'time' => ['datetime'], 'data' => ['value'],
        'details' => ['open'], 'summary' => [],
        'ul' => [], 'ol' => ['start', 'reversed', 'type'], 'li' => ['value'],
        'dl' => [], 'dt' => [], 'dd' => [],
        'table' => [], 'caption' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan', 'headers', 'scope', 'abbr'],
        'td' => ['colspan', 'rowspan', 'headers'],
        'colgroup' => ['span'], 'col' => ['span'],
        'a' => ['href', 'target', 'rel', 'hreflang'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding'],
        'video' => ['src', 'poster', 'controls', 'width', 'height', 'muted', 'loop', 'playsinline', 'preload'],
        'audio' => ['src', 'controls', 'loop', 'preload'],
        'source' => ['src', 'type'],
        'iframe' => ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy', 'frameborder'],
    ];

    /** Attributs autorisés sur tous les éléments conservés. */
    private const ATTRIBUTS_GLOBAUX = [
        'class', 'id', 'style', 'title', 'lang', 'dir', 'role',
        'aria-label', 'aria-labelledby', 'aria-describedby', 'aria-hidden',
    ];

    /** Éléments retirés avec leur contenu. */
    private const SUPPRIMES = [
        'script', 'style', 'noscript', 'template', 'object', 'embed', 'applet', 'param',
        'form', 'input', 'button', 'select', 'textarea', 'option', 'optgroup', 'datalist', 'output',
        'meta', 'base', 'link', 'title', 'head', 'frame', 'frameset', 'svg', 'math', 'canvas', 'dialog', 'portal',
    ];

    /** Éléments retirés mais dont le contenu est conservé. */
    private const DEBALLES = ['html', 'body', 'font', 'center', 'label', 'fieldset', 'legend', 'picture', 'big', 'tt'];

    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * Assainit un HTML collé. Les blocs <style> sont extraits (renvoyés dans
     * « css », pour être isolés comme le CSS complémentaire).
     *
     * @return array{html: string, css: string}
     */
    public static function html(string $html): array
    {
        $html = str_replace("\r\n", "\n", $html);
        $css = [];
        if (preg_match_all('#<style\b[^>]*>(.*?)</style\s*>#is', $html, $m)) {
            $css = $m[1];
        }
        // Document complet collé : seul le contenu de <body> est gardé.
        if (preg_match('#<body\b[^>]*>(.*)</body\s*>#is', $html, $b)) {
            $html = $b[1];
        }
        $html = preg_replace('#<style\b[^>]*>.*?</style\s*>#is', '', $html) ?? '';

        if (trim($html) === '') {
            return ['html' => '', 'css' => trim(implode("\n", $css))];
        }

        $propre = self::sanitizer()->sanitizeFor('body', $html);
        // Iframes refusées (hôte non autorisé) : l'attribut src a été retiré, l'élément vide est supprimé.
        $propre = preg_replace('#<iframe\b(?![^>]*\ssrc=)[^>]*>.*?</iframe>#is', '', $propre) ?? '';

        return ['html' => trim($propre), 'css' => trim(implode("\n", $css))];
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig())
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'http', 'data'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withMaxInputLength(2_000_000)
            ->withAttributeSanitizer(new AttributsSurs((array) config('publications.iframes_autorises', [])));

        foreach (self::ELEMENTS as $element => $attributs) {
            $config = $config->allowElement($element, array_merge(self::ATTRIBUTS_GLOBAUX, $attributs));
        }
        foreach (self::SUPPRIMES as $element) {
            $config = $config->dropElement($element);
        }
        foreach (self::DEBALLES as $element) {
            $config = $config->blockElement($element);
        }
        // Vidéos intégrées : isolées du site (pas d'accès à la page, ni de navigation du site).
        $config = $config->forceAttribute('iframe', 'sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups')
            ->forceAttribute('iframe', 'referrerpolicy', 'strict-origin-when-cross-origin');

        return self::$sanitizer = new HtmlSanitizer($config);
    }

    // ─── CSS ────────────────────────────────────────────────────────────────

    /** Propriétés et valeurs interdites dans une déclaration CSS. */
    private const CSS_INTERDIT = '/expression\s*\(|javascript\s*:|vbscript\s*:|-moz-binding|\bbehavior\s*:|@import|<\/?\s*style|<!--|-->/i';

    /** At-rules dont le contenu (règles) est conservé et préfixé. */
    private const AT_RULES_BLOCS = ['media', 'supports', 'container', 'layer'];

    /**
     * CSS assaini, chaque sélecteur préfixé par $prefixe (ex. « .dk-pub-12 »).
     * Les noms d'animations (@keyframes) sont rendus propres à la publication.
     */
    public static function css(string $css, string $prefixe): string
    {
        $css = trim($css);
        if ($css === '') {
            return '';
        }
        try {
            $doc = (new Parser($css, Settings::create()->withLenientParsing(true)->withMultibyteSupport(true)))->parse();
        } catch (Throwable $e) {
            report($e);

            return '';
        }

        $suffixe = '-'.preg_replace('/[^a-z0-9]+/i', '', $prefixe);
        $animations = [];
        self::collecterAnimations($doc, $animations, $suffixe);

        $sortie = self::rendreListe($doc, $prefixe, $animations);

        // Jamais de « < » dans un bloc <style> (impossible de fermer la balise).
        return trim(str_replace('<', '\\3c ', $sortie));
    }

    /** @param array<string,string> $animations nom d'origine => nom isolé */
    private static function collecterAnimations(CSSList $liste, array &$animations, string $suffixe): void
    {
        foreach ($liste->getContents() as $item) {
            if ($item instanceof KeyFrame) {
                $nom = $item->getAnimationName();
                if (preg_match('/^[a-zA-Z_][\w-]*$/', $nom)) {
                    $animations[$nom] = $nom.$suffixe;
                }
            } elseif ($item instanceof CSSList) {
                self::collecterAnimations($item, $animations, $suffixe);
            }
        }
    }

    private static function rendreListe(CSSList $liste, string $prefixe, array $animations): string
    {
        $format = OutputFormat::createCompact();
        $sortie = '';

        foreach ($liste->getContents() as $item) {
            try {
                if ($item instanceof DeclarationBlock) {
                    $selecteurs = [];
                    foreach ($item->getSelectors() as $s) {
                        $sel = self::prefixerSelecteur(trim($s->render($format)), $prefixe);
                        if ($sel !== null) {
                            $selecteurs[] = $sel;
                        }
                    }
                    $declarations = self::declarations($item->getDeclarations(), $animations);
                    if ($selecteurs && $declarations !== '') {
                        $sortie .= implode(',', $selecteurs).'{'.$declarations."}\n";
                    }
                } elseif ($item instanceof KeyFrame) {
                    $nom = $animations[$item->getAnimationName()] ?? null;
                    if ($nom === null) {
                        continue;
                    }
                    $etapes = '';
                    foreach ($item->getContents() as $etape) {
                        if ($etape instanceof DeclarationBlock) {
                            $sels = array_map(fn ($s) => trim($s->render($format)), $etape->getSelectors());
                            $sels = array_filter($sels, fn ($s) => preg_match('/^(from|to|\d{1,3}(\.\d+)?%)$/i', $s));
                            $decl = self::declarations($etape->getDeclarations(), []);
                            if ($sels && $decl !== '') {
                                $etapes .= implode(',', $sels).'{'.$decl.'}';
                            }
                        }
                    }
                    $sortie .= '@'.$item->getVendorKeyFrame().' '.$nom.'{'.$etapes."}\n";
                } elseif ($item instanceof AtRuleBlockList) {
                    if (! in_array(strtolower($item->atRuleName()), self::AT_RULES_BLOCS, true)) {
                        continue;
                    }
                    $args = trim($item->atRuleArgs());
                    if (preg_match(self::CSS_INTERDIT, $args) || str_contains($args, '{') || str_contains($args, '}')) {
                        continue;
                    }
                    $interieur = self::rendreListe($item, $prefixe, $animations);
                    if ($interieur !== '') {
                        $sortie .= '@'.strtolower($item->atRuleName()).($args !== '' ? ' '.$args : '').'{'.$interieur."}\n";
                    }
                } elseif ($item instanceof AtRuleSet) {
                    // Seul @font-face est conservé (polices hébergées en https ou sur le site).
                    if (strtolower($item->atRuleName()) !== 'font-face') {
                        continue;
                    }
                    $decl = self::declarations($item->getDeclarations(), []);
                    if ($decl !== '') {
                        $sortie .= '@font-face{'.$decl."}\n";
                    }
                }
                // @import, @charset, @namespace, @page… : ignorés.
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $sortie;
    }

    /** Déclarations sûres, rendues en texte compact (« prop:valeur;… »). */
    private static function declarations(array $declarations, array $animations): string
    {
        $format = OutputFormat::createCompact();
        $out = [];
        foreach ($declarations as $d) {
            $texte = rtrim(trim($d->render($format)), ';');
            $prop = strtolower($d->getPropertyName());
            if ($texte === '' || ! self::declarationSure($texte)) {
                continue;
            }
            if ($animations && in_array($prop, ['animation', 'animation-name', '-webkit-animation', '-webkit-animation-name'], true)) {
                [$nom, $valeur] = explode(':', $texte, 2);
                foreach ($animations as $origine => $isole) {
                    $valeur = preg_replace('/(?<![\w-])'.preg_quote($origine, '/').'(?![\w-])/', $isole, $valeur);
                }
                $texte = $nom.':'.$valeur;
            }
            $out[] = $texte;
        }

        return implode(';', $out);
    }

    /** Une déclaration (« prop: valeur ») est-elle sans danger ? */
    public static function declarationSure(string $declaration): bool
    {
        if (preg_match(self::CSS_INTERDIT, $declaration)) {
            return false;
        }
        // Échappements CSS (\6a avascript…) : refusés hors propriété « content ».
        if (str_contains($declaration, '\\') && ! preg_match('/^\s*content\s*:/i', $declaration)) {
            return false;
        }
        if (preg_match_all('/url\(\s*([\'"]?)(.*?)\1\s*\)/is', $declaration, $m)) {
            foreach ($m[2] as $url) {
                if (! self::urlCssAutorisee(trim($url))) {
                    return false;
                }
            }
        } elseif (stripos($declaration, 'url(') !== false) {
            return false;
        }
        // image-set(), image() et src() peuvent charger des ressources sans url() explicite.
        if (preg_match('/\b(image-set|-webkit-image-set|src)\s*\(/i', $declaration)) {
            return false;
        }

        return true;
    }

    /** url() autorisée : https:, chemin du site (/…) ou relatif, data:image (raster ou SVG). */
    public static function urlCssAutorisee(string $url): bool
    {
        if (preg_match('#^https://#i', $url)) {
            return true;
        }
        if (preg_match('#^data:image/(png|jpe?g|gif|webp|avif|svg\+xml)[;,]#i', $url)) {
            return true;
        }
        // Chemin local : pas de schéma, pas de « // » (URL protocole-relative).
        if (str_starts_with($url, '//')) {
            return false;
        }

        return $url !== '' && ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $url);
    }

    /**
     * Préfixe un sélecteur par le conteneur ; html, body et :root sont remplacés
     * par le conteneur lui-même. Renvoie null pour un sélecteur inutilisable.
     */
    public static function prefixerSelecteur(string $selecteur, string $prefixe): ?string
    {
        $selecteur = trim($selecteur);
        if ($selecteur === '' || str_contains($selecteur, '{') || str_contains($selecteur, '}') || str_contains($selecteur, '<')) {
            return null;
        }
        $s = $selecteur;
        $racine = false;
        if (preg_match('/^(?::root|html)(?![\w-])/i', $s, $m)) {
            $s = substr($s, strlen($m[0]));
            $racine = true;
            $t = (string) preg_replace('/^\s*>?\s*/', '', $s);
            if (preg_match('/^body(?![\w-])/i', $t, $m2)) {
                $s = substr($t, strlen($m2[0]));
            }
        } elseif (preg_match('/^body(?![\w-])/i', $s, $m)) {
            $s = substr($s, strlen($m[0]));
            $racine = true;
        }
        if (! $racine) {
            return $prefixe.' '.$selecteur;
        }
        if (trim($s) === '') {
            return $prefixe;
        }
        // « body .x » / « body > p » : descendant du conteneur ; « body.x » / « :root:hover » : le conteneur lui-même.
        if (preg_match('/^\s|^[>+~]/', $s)) {
            return $prefixe.' '.ltrim($s);
        }

        return $prefixe.$s;
    }
}
