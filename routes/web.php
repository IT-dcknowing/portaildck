<?php

/*
|--------------------------------------------------------------------------
| Portail DC-KNOWING — routes
|--------------------------------------------------------------------------
| Site vitrine du cabinet : une page d'accueil unique et les pages de
| services. Les outils de la suite Flow (RH Flow, Compta Flow…) sont des
| applications séparées, seulement liées depuis l'accueil.
*/

use App\Http\Controllers\ActualitesController;
use App\Http\Controllers\AdhesionCgaController;
use App\Http\Controllers\CGAController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CreationController;
use App\Http\Controllers\CreationSuiviController;
use App\Http\Controllers\FormationController;
use App\Http\Controllers\ModificationController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\RadiationController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TarifsController;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;
use Modules\LandingPage\Http\Controllers\LandingPageController;

// ── Espace d'administration (/admin) : voir routes/admin.php ──────────
Route::prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));

// ── Pages ──────────────────────────────────────────────────────────────
Route::get('/', [LandingPageController::class, 'index'])->name('landingpage.index');
// Ancienne copie de l'accueil, accessible en production avant la refonte : 301 vers l'équivalent exact.
Route::permanentRedirect('/test-landing', '/');

Route::get('/nos-offres', fn () => view('offre', [
    'plans' => Plan::where('is_active', 1)->get(),
]))->name('services.offres');

Route::get('/cga', [CGAController::class, 'index'])->name('services.cga');
// Adhésion en ligne au CGA : formulaire (noindex), puis ticket, PDF et pièces par liens signés uniquement.
Route::get('/cga/inscription', [AdhesionCgaController::class, 'formulaire'])->name('cga.inscription');
Route::middleware('signed')->group(function () {
    Route::get('/cga/inscription/reprise/{adhesion}', [AdhesionCgaController::class, 'reprise'])->name('cga.reprise');
    Route::get('/cga/ticket/{ticket}', [AdhesionCgaController::class, 'ticket'])->name('cga.ticket');
    Route::get('/cga/ticket/{ticket}/pdf', [AdhesionCgaController::class, 'ticketPdf'])->name('cga.ticket.pdf');
    Route::get('/cga/pieces/{document}', [AdhesionCgaController::class, 'piece'])->whereNumber('document')->name('cga.piece');
});
Route::get('/formation', fn () => view('formation'))->name('services.formation');
Route::get('/creation', [CreationController::class, 'index'])->name('services.creation');
// Parcours création : confirmation (session, juste après l'envoi) et espace « Suivi de mon dossier »
// (référence en ?ref=, code à 6 chiffres reçu par e-mail ; noindex, sans script tiers).
Route::get('/creation/confirmation', [CreationController::class, 'confirmation'])->name('creation.confirmation');
Route::get('/creation/suivi', [CreationSuiviController::class, 'index'])->name('creation.suivi');
Route::get('/creation/suivi/documents/{document}', [CreationSuiviController::class, 'document'])->whereNumber('document')->name('creation.suivi.document');
Route::post('/creation/suivi/connexion', [CreationSuiviController::class, 'connexion'])->middleware('throttle:10,1,creation-connexion')->name('creation.suivi.connexion');
Route::post('/creation/suivi/code', [CreationSuiviController::class, 'code'])->middleware('throttle:5,10,creation-code')->name('creation.suivi.code');
Route::post('/creation/suivi/deconnexion', [CreationSuiviController::class, 'deconnexion'])->name('creation.suivi.deconnexion');
// Compteurs séparés (préfixe) : les actions de l'espace ne bloquent pas les autres formulaires.
Route::middleware('throttle:30,1,creation-actions')->group(function () {
    Route::post('/creation/suivi/infos', [CreationSuiviController::class, 'infos'])->name('creation.suivi.infos');
    Route::post('/creation/suivi/devis/accepter', [CreationSuiviController::class, 'accepterDevis'])->name('creation.suivi.devis');
    Route::post('/creation/suivi/paiement/cabinet', [CreationSuiviController::class, 'paiementCabinet'])->name('creation.suivi.paiement.cabinet');
});
Route::middleware('throttle:15,1,creation-depots')->group(function () {
    Route::post('/creation/suivi/paiement/preuve', [CreationSuiviController::class, 'paiementPreuve'])->name('creation.suivi.paiement.preuve');
    Route::post('/creation/suivi/pieces/{piece}', [CreationSuiviController::class, 'deposerPiece'])->whereNumber('piece')->name('creation.suivi.piece');
});
Route::get('/modification', [ModificationController::class, 'index'])->name('services.modification');
Route::get('/radiation', [RadiationController::class, 'index'])->name('services.radiation');
// Ancienne page « Services juridiques » : doublon des formulaires de création, modification et radiation.
Route::permanentRedirect('/juridique', '/nos-offres');
Route::get('/actualites', [ActualitesController::class, 'index'])->name('actualites.index');
Route::get('/actualites/{slug}', [ActualitesController::class, 'show'])->name('actualites.show');

// Pages légales (contenu en cours de validation par le juridique du cabinet)
Route::get('/mentions-legales', fn () => view('legal', [
    'titre' => 'Mentions légales',
    'intro' => 'Informations légales relatives à l’éditeur et à l’hébergeur du portail DC-KNOWING.',
    'seo'   => ['title' => 'Mentions légales', 'description' => 'Mentions légales du cabinet DC-KNOWING (Abidjan, Côte d’Ivoire).'],
]))->name('legal.mentions');
Route::get('/cgu', fn () => view('legal', [
    'titre' => 'Conditions Générales d’Utilisation (CGU)',
    'intro' => 'Règles d’accès et d’utilisation des services en ligne proposés sur le portail DC-KNOWING.',
    'seo'   => ['title' => 'Conditions Générales d’Utilisation', 'description' => 'Conditions Générales d’Utilisation du portail DC-KNOWING.'],
]))->name('legal.cgu');
Route::get('/cgv', fn () => view('legal', [
    'titre' => 'Conditions Générales de Vente (CGV)',
    'intro' => 'Conditions applicables aux prestations de conseil, d’accompagnement et de formation du cabinet DC-KNOWING.',
    'seo'   => ['title' => 'Conditions Générales de Vente', 'description' => 'Conditions Générales de Vente du cabinet DC-KNOWING.'],
]))->name('legal.cgv');
Route::get('/politique-de-confidentialite', fn () => view('legal', [
    'titre' => 'Politique de confidentialité',
    'intro' => 'Engagement du cabinet DC-KNOWING concernant la collecte, le traitement et la protection de vos données personnelles.',
    'seo'   => ['title' => 'Politique de confidentialité', 'description' => 'Politique de confidentialité et protection des données personnelles — DC-KNOWING.'],
]))->name('legal.privacy');

// ── Fichiers d'exploration (SEO / GEO) ─────────────────────────────────
// Générés depuis config/seo.php ; sans session ni cookie.
Route::withoutMiddleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->group(function () {
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
    Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');
    Route::get('/sitemap_index.xml', [SeoController::class, 'sitemapIndex'])->name('seo.sitemap');
    Route::get('/sitemap-pages.xml', [SeoController::class, 'sitemapPages'])->name('seo.sitemap.pages');
    // Source unique des prix, en lecture (site, portail, application JPO). Aucune donnée personnelle.
    Route::get('/api/tarifs', [TarifsController::class, 'index'])->middleware('throttle:60,1')->name('api.tarifs');
    Route::get('/sitemap-ressources.xml', [SeoController::class, 'sitemapRessources'])->name('seo.sitemap.ressources');
    // Fichier de clé IndexNow (/{INDEXNOW_KEY}.txt) : 404 tant que la clé n'est pas configurée.
    Route::get('/{key}.txt', [SeoController::class, 'indexNowKey'])
        ->where('key', '[A-Za-z0-9-]{8,128}')->name('seo.indexnow.key');
});

// Centre de ressources : articles experts (Markdown) et profils d'auteurs
Route::get('/ressources', [\App\Http\Controllers\RessourcesController::class, 'index'])->name('ressources.index');
Route::get('/ressources/{slug}', [\App\Http\Controllers\RessourcesController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')->name('ressources.show');
Route::get('/experts/{slug}', [\App\Http\Controllers\RessourcesController::class, 'expert'])
    ->where('slug', '[a-z0-9-]+')->name('experts.show');

// ── Formulaires (e-mail à l'équipe + confirmation au client) ──────────
// 10 envois par minute et par adresse IP pour freiner les robots.
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/creation', [CreationController::class, 'store'])->name('storeSociete');
    Route::post('/modification', [ModificationController::class, 'store'])->name('storeModification');
    Route::post('/radiation', [RadiationController::class, 'store'])->name('storeRadiation');
    Route::post('/quote/submit', [QuoteController::class, 'submit'])->name('quote.submit');
    Route::post('/formation/submit', [FormationController::class, 'submit'])->name('formation.submit');
    Route::post('/contact/submit', [ContactController::class, 'submit'])->name('contact.submit');
    Route::post('/actualites/{slug}/inscription', [ActualitesController::class, 'inscrire'])->name('actualites.inscription');
});

// Adhésion CGA : enregistrement de chaque étape (brouillon) et validation finale.
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/cga/inscription/etape/{etape}', [AdhesionCgaController::class, 'etape'])->whereNumber('etape')->name('cga.etape');
    Route::post('/cga/inscription', [AdhesionCgaController::class, 'valider'])->name('cga.valider');
    Route::post('/cga/inscription/nouvelle', [AdhesionCgaController::class, 'nouvelle'])->name('cga.nouvelle');
    // Ancien formulaire en 8 étapes (page restée ouverte ou en cache) : renvoi vers l'inscription en ligne.
    Route::post('/cga/store', fn () => redirect()->route('cga.inscription', [], 303)
        ->with('error', "Le formulaire d'adhésion a changé : merci de remplir l'inscription en ligne ci-dessous."))->name('storeCGA');
});

// ── Assistant IA ───────────────────────────────────────────────────────
// Relais OpenRouter côté serveur (clé jamais exposée).
// CSRF via le groupe web, 15 messages/min/IP + 100/jour/IP côté contrôleur.
Route::post('/api/chat', [ChatController::class, 'respond'])
    ->middleware('throttle:15,1')->name('api.chat');
Route::post('/api/callback', [ChatController::class, 'callback'])
    ->middleware('throttle:15,1')->name('api.callback');
