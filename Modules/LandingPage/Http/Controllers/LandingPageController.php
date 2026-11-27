<?php

namespace Modules\LandingPage\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Plan;

class LandingPageController extends Controller
{
    /**
     * Page d'accueil du portail (page unique du cabinet).
     */
    public function index()
    {
        $plans = Plan::where('is_active', 1)->get();

        return view('landingpage::index', compact('plans'));
    }
}
