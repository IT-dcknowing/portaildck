<?php

namespace Tests\Feature\Admin;

use App\Support\Assainisseur;
use Tests\TestCase;

class AssainissementTest extends TestCase
{
    public function test_elements_et_attributs_dangereux_neutralises(): void
    {
        $html = Assainisseur::html(<<<'HTML'
<p onclick="alert(1)">Texte</p>
<script>alert('x')</script>
<img src="x" onerror="alert(2)" alt="img">
<a href="javascript:alert(3)">lien</a><a href=" JaVaScRiPt:alert(4)">lien2</a><a href="vbscript:x">v</a>
<a href="data:text/html;base64,PHNjcmlwdD4=">d</a><img src="data:text/html;base64,AAAA" alt="d">
<iframe src="https://evil.example/"></iframe>
<object data="x.swf"></object><embed src="y.swf">
<form action="/x"><input name="a"><button>Envoyer</button></form>
<meta http-equiv="refresh" content="0;url=https://evil"><base href="https://evil/"><link rel="stylesheet" href="https://evil/x.css">
<svg onload="alert(5)"><script>alert(6)</script></svg>
<div style="background:url(javascript:alert(7)); color: red; width: expression(alert(8))">ok</div>
HTML)['html'];

        foreach (['<script', 'onclick', 'onerror', 'onload', 'javascript:', 'JaVaScRiPt', 'vbscript:', 'data:text', '<iframe', '<object', '<embed', '<form', '<input', '<button', '<meta', '<base', '<link', '<svg', 'expression(', 'alert('] as $interdit) {
            $this->assertStringNotContainsStringIgnoringCase($interdit, $html, "« {$interdit} » subsiste");
        }
        $this->assertStringContainsString('<p>Texte</p>', $html);
        $this->assertStringContainsString('style="color: red"', $html);
    }

    public function test_html_riche_conserve(): void
    {
        $source = '<section class="intro" id="debut"><h2>Titre</h2><p>Un <strong>paragraphe</strong> avec <a href="https://exemple.ci" target="_blank" rel="noopener">un lien</a> et <a href="/ressources">un lien interne</a>.</p>'
            .'<ul><li>un</li></ul><ol start="3"><li>trois</li></ol>'
            .'<table><thead><tr><th colspan="2">A</th></tr></thead><tbody><tr><td>1</td><td style="width:50%">2</td></tr></tbody></table>'
            .'<figure><img src="/medias/2026/12/a.webp" alt="Une image" width="800" height="600"><figcaption>Légende</figcaption></figure>'
            .'<blockquote cite="https://exemple.ci">Citation</blockquote><aside class="encadre"><div><span class="x">s</span></div></aside>'
            .'<img src="data:image/png;base64,iVBORw0KGgo=" alt="pixel">'
            .'<iframe src="https://www.youtube.com/embed/abc123" title="Vidéo" allowfullscreen></iframe></section>';
        $html = Assainisseur::html($source)['html'];

        foreach (['<section class="intro" id="debut">', '<h2>Titre</h2>', '<strong>paragraphe</strong>', 'href="https://exemple.ci"', 'target="_blank"',
            'href="/ressources"', '<ol start="3">', '<th colspan="2">A</th>', 'style="width:50%"', '<figcaption>Légende</figcaption>',
            'src="/medias/2026/12/a.webp"', 'alt="Une image"', '<blockquote cite="https://exemple.ci">', '<aside class="encadre">', '<span class="x">',
            'src="data:image/png;base64,', 'src="https://www.youtube.com/embed/abc123"', 'sandbox='] as $attendu) {
            $this->assertStringContainsString($attendu, $html);
        }
    }

    public function test_style_colle_dans_le_html_extrait_pour_isolation(): void
    {
        $r = Assainisseur::html('<html><head><style>.carte{color:red}</style></head><body><div class="carte">x</div></body></html>');
        $this->assertSame('<div class="carte">x</div>', $r['html']);
        $this->assertSame('.carte{color:red}', $r['css']);
    }

    public function test_css_isole_et_prefixe(): void
    {
        $css = Assainisseur::css(<<<'CSS'
@import url("https://evil.example/x.css");
@charset "utf-8";
body { margin: 0 }
:root { --or: #FFD700 }
html body .titre { color: var(--or) }
.carte, h2 > a { padding: 4px }
@media (max-width: 600px) { .carte { padding: 2px } p { font-size: 14px } }
.a { background: url(http://evil.example/x.png) }
.b { background: url('/images/fond.png') no-repeat }
.c { width: expression(alert(1)) }
.d { background-image: url(javascript:alert(1)) }
.e { behavior: url(x.htc) }
@keyframes pulse { from { opacity: 0 } to { opacity: 1 } }
.f { animation: pulse 2s infinite }
.g { content: "</style><script>alert(1)</script>" }
CSS, '.dk-pub-12');

        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('evil.example', $css);
        $this->assertStringNotContainsString('expression', $css);
        $this->assertStringNotContainsString('javascript', $css);
        $this->assertStringNotContainsString('behavior', $css);
        $this->assertStringNotContainsString('</style', $css);
        $this->assertStringNotContainsString('<', $css);
        $this->assertStringContainsString('.dk-pub-12{margin:0}', $css);
        $this->assertStringContainsString('.dk-pub-12{--or:#ffd700}', $css);
        $this->assertStringContainsString('.dk-pub-12 .titre{', $css);
        $this->assertStringContainsString('.dk-pub-12 .carte,.dk-pub-12 h2>a{padding:4px}', $css);
        $this->assertStringContainsString('@media (max-width: 600px){.dk-pub-12 .carte{padding:2px}', $css);
        $this->assertStringContainsString('.dk-pub-12 p{font-size:14px}', $css);
        $this->assertStringContainsString('.dk-pub-12 .b{background:url("/images/fond.png") no-repeat}', $css);
        $this->assertStringContainsString('@keyframes pulse-dkpub12', $css);
        $this->assertStringContainsString('animation:pulse-dkpub12 2s infinite', $css);

        // Chaque règle hors at-rule commence par le préfixe.
        foreach (preg_split('/\n/', trim($css)) as $ligne) {
            if ($ligne !== '' && $ligne[0] !== '@' && $ligne !== '}') {
                $this->assertStringStartsWith('.dk-pub-12', $ligne, "Règle non isolée : {$ligne}");
            }
        }
    }
}
