<?php

/*
|--------------------------------------------------------------------------
| Espace d'administration (/admin)
|--------------------------------------------------------------------------
| Chargé depuis routes/web.php avec le préfixe /admin et le nom « admin. ».
| Les routes de chaque module sont dans routes/admin/*.php et sont toutes
| protégées par le middleware « admin » (compte users.role = admin).
*/

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(\App\Http\Middleware\AdminHeaders::class)->group(function () {
    Route::get('/connexion', [AuthController::class, 'formulaire'])->name('login');
    Route::post('/connexion', [AuthController::class, 'connexion'])->middleware('throttle:20,1')->name('login.submit');

    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function () {
        Route::post('/deconnexion', [AuthController::class, 'deconnexion'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        foreach (glob(__DIR__.'/admin/*.php') ?: [] as $fichier) {
            require $fichier;
        }
    });
});
