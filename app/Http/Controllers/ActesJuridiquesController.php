<?php

namespace App\Http\Controllers;

class ActesJuridiquesController extends Controller
{
    /**
     * Page de présentation des services juridiques.
     */
    public function index()
    {
        return view('Acte-Juridique');
    }
}
