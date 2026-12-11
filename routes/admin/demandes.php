<?php

/*
| Module « Demandes » : soumissions des formulaires publics (lecture, consultation, export).
| Chargé par routes/admin.php dans le groupe protégé (préfixe /admin, noms « admin. »).
*/

use App\Http\Controllers\Admin\DemandesController;
use Illuminate\Support\Facades\Route;

Route::get('/demandes', [DemandesController::class, 'index'])->name('demandes.index');
Route::get('/demandes/export', [DemandesController::class, 'export'])->name('demandes.export');
Route::get('/demandes/{demande}', [DemandesController::class, 'show'])->whereNumber('demande')->name('demandes.show');
Route::post('/demandes/{demande}/non-lue', [DemandesController::class, 'nonLue'])->whereNumber('demande')->name('demandes.non-lue');
