<?php

/*
| Module « Dossiers de création » (parcours création d'entreprise, spécification §4 à §6)
| et page « Mon profil » du conseiller. Chargé par routes/admin.php dans le groupe
| protégé (préfixe /admin, noms « admin. »).
*/

use App\Http\Controllers\Admin\CreationsController;
use App\Http\Controllers\Admin\ProfilController;
use Illuminate\Support\Facades\Route;

Route::get('/creations', [CreationsController::class, 'index'])->name('creations.index');

Route::prefix('/creations/{dossier}')->whereNumber('dossier')->name('creations.')->group(function () {
    Route::get('/', [CreationsController::class, 'show'])->name('show');
    Route::post('/conseiller', [CreationsController::class, 'conseiller'])->name('conseiller');
    Route::post('/devis', [CreationsController::class, 'devis'])->name('devis');
    Route::post('/pieces/{piece}', [CreationsController::class, 'piece'])->whereNumber('piece')->name('piece');
    Route::post('/pieces/{piece}/fichier', [CreationsController::class, 'pieceFichier'])->whereNumber('piece')->name('piece.fichier');
    Route::get('/pieces/{piece}/fichiers/{index}', [CreationsController::class, 'telechargerPiece'])->whereNumber(['piece', 'index'])->name('piece.telecharger');
    Route::post('/paiements/{paiement}/valider', [CreationsController::class, 'validerPaiement'])->whereNumber('paiement')->name('paiement.valider');
    Route::post('/paiements/{paiement}/refuser', [CreationsController::class, 'refuserPaiement'])->whereNumber('paiement')->name('paiement.refuser');
    Route::get('/paiements/{paiement}/preuve', [CreationsController::class, 'preuve'])->whereNumber('paiement')->name('paiement.preuve');
    Route::post('/encaissement', [CreationsController::class, 'encaissement'])->name('encaissement');
    Route::post('/actes-signes', [CreationsController::class, 'actesSignes'])->name('actes');
    Route::post('/cepici', [CreationsController::class, 'cepici'])->name('cepici');
    Route::post('/documents', [CreationsController::class, 'document'])->name('document');
    Route::get('/documents/{document}', [CreationsController::class, 'telechargerDocument'])->whereNumber('document')->name('document.telecharger');
    Route::post('/cloturer', [CreationsController::class, 'cloturer'])->name('cloturer');
    Route::post('/annuler', [CreationsController::class, 'annuler'])->name('annuler');
});

Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');
