<?php

namespace App\Http\Controllers;

use App\Models\AdhesionRequest;
use App\Support\Tarifs;

/**
 * Page de présentation du Centre de Gestion Agréé (/cga), parcours §1 points 1 à 3 :
 * le centre, sa prise en charge, ce qu'il attend de l'adhérent, les prix,
 * les avantages fiscaux, un simulateur et le bouton « S'inscrire au CGA ».
 * Le formulaire est sur /cga/inscription (AdhesionCgaController).
 */
class CGAController extends Controller
{
    public function index()
    {
        return view('cga.presentation', [
            'cga' => Tarifs::parametresCga(),
            'exemple' => Tarifs::calculCga((int) Tarifs::get('cga.cotisation_seuil_ca')),
            'frais' => Tarifs::fraisHorsHonoraires(),
            'tauxCotisation' => Tarifs::nombre(Tarifs::get('cga.cotisation_taux')),
            'regimes' => AdhesionRequest::REGIMES,
        ]);
    }
}
