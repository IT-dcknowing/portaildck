<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        // En-têtes de sécurité + X-Robots-Tag sur /api. Enregistré en global :
        // couvre tout le groupe web ET les pages d'erreur (404 hors route).
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Provenance marketing (utm_*, gclid, fbclid) mémorisée en session pour les demandes.
        $middleware->web(append: [\App\Http\Middleware\CaptureProvenance::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Erreurs serveur visibles dans le journal du back-office (catégorie « technique »).
        // Pour une erreur SQL, seule la requête sans ses valeurs est gardée (pas de donnée personnelle).
        $exceptions->report(function (\Throwable $e) {
            $message = $e instanceof \Illuminate\Database\QueryException
                ? 'Erreur base de données ('.$e->getCode().') : '.$e->getSql()
                : class_basename($e).' : '.$e->getMessage();
            \App\Support\Journal::technique('erreur.serveur', 'erreur', mb_substr($message, 0, 500), [
                'fichier' => basename($e->getFile()).':'.$e->getLine(),
                'chemin' => request()?->path(),
            ]);
        });
    })->create();
