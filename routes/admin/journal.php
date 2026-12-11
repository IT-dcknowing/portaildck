<?php

/*
| Module « Journal » : consultation des activités (lecture seule, aucune modification possible).
| Chargé par routes/admin.php dans le groupe protégé (préfixe /admin, noms « admin. »).
*/

use App\Http\Controllers\Admin\JournalController;
use Illuminate\Support\Facades\Route;

Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
