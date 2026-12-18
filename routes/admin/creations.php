<?php

/*
| Demandes de formalisation suivies par e-mail (docs/creation/back-office.md)
| et page « Mon profil » du conseiller. Chargé par routes/admin.php dans le
| groupe protégé (préfixe /admin, noms « admin. »).
*/

use App\Http\Controllers\Admin\CreationsController;
use App\Http\Controllers\Admin\ProfilController;
use Illuminate\Support\Facades\Route;

Route::get('/creations', [CreationsController::class, 'index'])->name('creations.index');

// E-mails reçus impossibles à rattacher automatiquement.
Route::get('/creations/emails-non-rattaches', [CreationsController::class, 'emails'])->name('creations.emails');
Route::post('/creations/emails-non-rattaches/{email}/rattacher', [CreationsController::class, 'rattacher'])->whereNumber('email')->name('creations.emails.rattacher');
Route::post('/creations/emails-non-rattaches/{email}/ecarter', [CreationsController::class, 'ecarter'])->whereNumber('email')->name('creations.emails.ecarter');
Route::get('/creations/emails-non-rattaches/{email}/pieces/{index}', [CreationsController::class, 'pieceNonRattachee'])->whereNumber(['email', 'index'])->name('creations.emails.piece');

Route::prefix('/creations/{dossier}')->whereNumber('dossier')->name('creations.')->group(function () {
    Route::get('/', [CreationsController::class, 'show'])->name('show');
    Route::post('/statut', [CreationsController::class, 'statut'])->name('statut');
    Route::post('/conseiller', [CreationsController::class, 'conseiller'])->name('conseiller');
    Route::post('/pieces-recues', [CreationsController::class, 'piecesRecues'])->name('pieces');
    Route::post('/pieces-manquantes', [CreationsController::class, 'piecesManquantes'])->name('pieces_manquantes');
    Route::post('/confirmation', [CreationsController::class, 'renvoyerConfirmation'])->name('confirmation');
    Route::get('/messages/{message}/pieces/{index}', [CreationsController::class, 'piece'])->whereNumber(['message', 'index'])->name('piece');
});

Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');
