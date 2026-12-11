<?php

/*
| Back-office : bibliothèque de médias (préfixe /admin/medias, noms admin.medias.*).
*/

use App\Http\Controllers\Admin\MediasController;
use Illuminate\Support\Facades\Route;

Route::prefix('medias')->name('medias.')->controller(MediasController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::put('/{media}', 'update')->whereNumber('media')->name('update');
    Route::delete('/{media}', 'destroy')->whereNumber('media')->name('destroy');
});
