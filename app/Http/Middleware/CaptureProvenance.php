<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provenance marketing : sur une page visitée avec des paramètres utm_*, gclid
 * ou fbclid, mémorise ces valeurs, la page d'arrivée et le site d'origine
 * (referer externe) dans la session. Elles sont jointes aux demandes envoyées
 * ensuite. Aucun cookie supplémentaire, rien n'est transmis à un tiers.
 */
class CaptureProvenance
{
    public const SESSION = 'dck_provenance';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->hasSession() && ! $request->is('admin', 'admin/*')) {
            $valeurs = [];
            foreach ((array) config('demandes.provenance', []) as $cle) {
                $v = $request->query($cle);
                if (is_string($v) && ($v = trim($v)) !== '') {
                    $valeurs[$cle] = mb_substr($v, 0, 255);
                }
            }

            if ($valeurs) {
                $referer = (string) $request->headers->get('referer', '');
                $hote = parse_url($referer, PHP_URL_HOST);
                $externe = $hote && strcasecmp($hote, $request->getHost()) !== 0;

                $request->session()->put(self::SESSION, $valeurs + [
                    'page_arrivee' => mb_substr($request->fullUrl(), 0, 2000),
                    'referer' => $externe ? mb_substr($referer, 0, 2000) : null,
                    'le' => now()->toDateTimeString(),
                ]);
            }
        }

        return $next($request);
    }
}
