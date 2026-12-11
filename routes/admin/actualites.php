<?php

/*
| Back-office : module « Actualites » (préfixe /admin/actualites, noms admin.actualites.*).
| Chargé par routes/admin.php dans le groupe protégé (administrateurs).
*/

use App\Http\Controllers\Admin\ActualitesController;
use Illuminate\Support\Facades\Route;

Route::prefix('actualites')->name('actualites.')->controller(ActualitesController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/creer', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    // POST (création) ou PUT (formulaire de modification, méthode simulée) : aperçu du contenu non enregistré.
    Route::match(['post', 'put'], '/apercu', 'apercuFormulaire')->name('apercu.formulaire');
    Route::get('/{id}/modifier', 'edit')->whereNumber('id')->name('edit');
    Route::put('/{id}', 'update')->whereNumber('id')->name('update');
    Route::get('/{id}/apercu', 'apercu')->whereNumber('id')->name('apercu');
    Route::post('/{id}/depublier', 'depublier')->whereNumber('id')->name('depublier');
    Route::post('/{id}/archiver', 'archiver')->whereNumber('id')->name('archiver');
    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    Route::get('/{id}/versions', 'versions')->whereNumber('id')->name('versions');
    Route::get('/{id}/versions/{version}', 'version')->whereNumber(['id', 'version'])->name('version');
    Route::post('/{id}/versions/{version}/restaurer', 'restaurer')->whereNumber(['id', 'version'])->name('restaurer');
});
