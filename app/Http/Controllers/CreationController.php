<?php

namespace App\Http\Controllers;

use App\Models\Entreprise;
use App\Services\FormSubmission;
use Illuminate\Http\Request;

class CreationController extends Controller
{
    public function index()
    {
        return view('Creation');
    }

    public function store(Request $request, FormSubmission $forms)
    {
        $data = $request->validate([
            'formejuridique'  => 'required|string|in:sasu,sas,sarl,sa,snc,autre',
            'denomination'    => 'required|string|max:255',
            'capital'         => 'required|numeric|min:0',
            'nombre_associes' => 'required|integer|min:1',
            'objet_social'    => 'required|string|max:5000',
            'nom'             => 'required|string|max:255',
            'siege_social'    => 'required|string|max:255',
            'ville'           => 'required|string|max:100',
            'duree'           => 'required|integer|min:1|max:99',
            'email'           => 'required|email|max:255',
            'telephone'       => 'required|string|max:30',
        ], [], [
            'formejuridique' => 'forme juridique', 'denomination' => 'dénomination sociale',
            'nombre_associes' => "nombre d'associés", 'objet_social' => 'objet social',
            'nom' => 'nom du représentant légal', 'siege_social' => 'siège social', 'duree' => 'durée',
        ]);

        $sections = [
            'Société' => FormSubmission::fields(
                ['formejuridique' => strtoupper($data['formejuridique'])] + $data,
                [
                    'formejuridique' => 'Forme juridique', 'denomination' => 'Dénomination sociale',
                    'capital' => 'Capital social (FCFA)', 'nombre_associes' => "Nombre d'associés",
                    'objet_social' => 'Objet social', 'siege_social' => 'Siège social', 'ville' => 'Ville',
                    'duree' => 'Durée (années)',
                ]
            ),
            'Contact' => FormSubmission::fields($data, [
                'nom' => 'Représentant légal', 'email' => 'E-mail', 'telephone' => 'Téléphone',
            ]),
        ];

        $result = $forms->handle(
            type: 'creation',
            data: $data,
            teamView: 'emails.team_notification',
            teamViewData: ['label' => FormSubmission::TYPES['creation'], 'sections' => $sections],
            subject: 'Nouvelle demande de création — ' . $data['denomination'],
            persist: fn () => Entreprise::create([
                'forme_juridique'      => $data['formejuridique'],
                'denomination_sociale' => $data['denomination'],
                'capital_social'       => $data['capital'],
                'nombre_associes'      => $data['nombre_associes'],
                'objet_social'         => $data['objet_social'],
                'siege_social'         => $data['siege_social'],
                'ville'                => mb_strtolower($data['ville']),
                'duree_entreprise'     => $data['duree'],
                'nom_representant'     => $data['nom'],
                'telephone'            => $data['telephone'],
                'email'                => $data['email'],
                'user_id'              => auth()->id(),
            ]),
            clientEmail: $data['email'],
            clientName: $data['nom'],
            summary: $sections['Société'],
        );

        if (! $result->received()) {
            return back()->withInput()->with('error', "Votre demande n'a pas pu être transmise. Réessayez dans quelques minutes ou appelez-nous.");
        }

        return back()->with('success', 'Votre demande de création est bien reçue. Un e-mail de confirmation vous a été envoyé ; nous vous contactons sous 48 h.');
    }
}
