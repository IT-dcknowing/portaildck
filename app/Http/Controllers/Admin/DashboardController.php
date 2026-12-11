<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** Tableau de bord : complété par le module « Demandes » (chiffres réels). */
class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard');
    }
}
