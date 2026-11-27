<?php

/*
|--------------------------------------------------------------------------
| Portail DC-KNOWING — routes
|--------------------------------------------------------------------------
| Site vitrine du cabinet : une page d'accueil unique et les pages de
| services. Les outils de la suite Flow (RH Flow, Compta Flow…) sont des
| applications séparées, seulement liées depuis l'accueil.
*/

use App\Http\Controllers\ActesJuridiquesController;
use App\Http\Controllers\ActualitesController;
use App\Http\Controllers\CGAController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CreationController;
use App\Http\Controllers\FormationController;
use App\Http\Controllers\ModificationController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\RadiationController;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;
use Modules\LandingPage\Http\Controllers\LandingPageController;

// ── Pages ──────────────────────────────────────────────────────────────
Route::get('/', [LandingPageController::class, 'index'])->name('landingpage.index');

Route::get('/nos-offres', fn () => view('offre', [
    'plans' => Plan::where('is_active', 1)->get(),
]))->name('services.offres');

Route::get('/cga', [CGAController::class, 'index'])->name('services.cga');
Route::get('/formation', fn () => view('formation'))->name('services.formation');
Route::get('/creation', [CreationController::class, 'index'])->name('services.creation');
Route::get('/modification', [ModificationController::class, 'index'])->name('services.modification');
Route::get('/radiation', [RadiationController::class, 'index'])->name('services.radiation');
Route::get('/juridique', [ActesJuridiquesController::class, 'index'])->name('services.juridique');
Route::get('/actualites', [ActualitesController::class, 'index'])->name('actualites.index');
Route::get('/actualites/{slug}', [ActualitesController::class, 'show'])->name('actualites.show');

// Centre de ressources : articles experts (Markdown) et profils d'auteurs
Route::get('/ressources', [\App\Http\Controllers\RessourcesController::class, 'index'])->name('ressources.index');
Route::get('/ressources/{slug}', [\App\Http\Controllers\RessourcesController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')->name('ressources.show');
Route::get('/experts/{slug}', [\App\Http\Controllers\RessourcesController::class, 'expert'])
    ->where('slug', '[a-z0-9-]+')->name('experts.show');

// ── Formulaires (e-mail à l'équipe + confirmation au client) ──────────
// 10 envois par minute et par adresse IP pour freiner les robots.
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/cga/store', [CGAController::class, 'store'])->name('storeCGA');
    Route::post('/creation', [CreationController::class, 'store'])->name('storeSociete');
    Route::post('/modification', [ModificationController::class, 'store'])->name('storeModification');
    Route::post('/radiation', [RadiationController::class, 'store'])->name('storeRadiation');
    Route::post('/quote/submit', [QuoteController::class, 'submit'])->name('quote.submit');
    Route::post('/formation/submit', [FormationController::class, 'submit'])->name('formation.submit');
    Route::post('/contact/submit', [ContactController::class, 'submit'])->name('contact.submit');
    Route::post('/actualites/{slug}/inscription', [ActualitesController::class, 'inscrire'])->name('actualites.inscription');
});

// ── Assistant IA ───────────────────────────────────────────────────────
// Relais OpenRouter côté serveur (clé jamais exposée).
// CSRF via le groupe web, 15 messages/min/IP + 100/jour/IP côté contrôleur.
Route::post('/api/chat', [ChatController::class, 'respond'])
    ->middleware('throttle:15,1')->name('api.chat');
Route::post('/api/callback', [ChatController::class, 'callback'])
    ->middleware('throttle:15,1')->name('api.callback');
