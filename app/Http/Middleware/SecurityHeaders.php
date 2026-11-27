<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité communs + noindex sur tout ce qui n'est pas une page publique.
 * Pas de Content-Security-Policy stricte : les pages contiennent beaucoup de
 * scripts et styles inline (risque de casse).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        // HSTS seulement en production servie en HTTPS (sans includeSubDomains :
        // les sous-domaines Flow ont leur propre configuration).
        if (app()->environment('production') && $request->secure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Réponses d'API / JSON : jamais indexées.
        if ($request->is('api', 'api/*') || $response instanceof JsonResponse) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
