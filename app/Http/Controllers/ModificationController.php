<?php

namespace App\Http\Controllers;

use App\Models\ModificationEntreprise;
use App\Services\FormSubmission;
use Illuminate\Http\Request;

class ModificationController extends Controller
{
    public const TYPES = [
        'denomination' => 'Changement de dénomination',
        'siege'        => 'Transfert de siège social',
        'capital'      => 'Modification du capital',
        'dirigeant'    => 'Changement de dirigeant / gérant',
        'cession'      => 'Cession de parts / actions',
        'objet'        => "Modification de l'objet social",
        'forme'        => 'Transformation de la forme juridique',
        'autre'        => 'Autre modification',
    ];

    public function index()
    {
        return view('Modification', ['types' => self::TYPES]);
    }

    public function store(Request $request, FormSubmission $forms)
    {
        $data = $request->validate([
            'type_modification' => 'required|string|in:' . implode(',', array_keys(self::TYPES)),
            'forme_juridique'   => 'required|string|in:sasu,sas,sarl,sa,snc,autre',
            'denomination'      => 'required|string|max:255',
            'capital'           => 'required|numeric|min:0',
            'nb_associes'       => 'required|integer|min:1',
            'objet'             => 'required|string|max:5000',
            'ville'             => 'required|string|max:100',
            'siege'             => 'required|string|max:255',
            'nom'               => 'required|string|max:255',
            'email'             => 'required|email|max:255',
            'telephone'         => 'required|string|max:30',
        ], [], [
            'type_modification' => 'type de modification', 'forme_juridique' => 'forme juridique',
            'nb_associes' => "nombre d'associés", 'objet' => 'description de la modification',
            'siege' => 'siège social',
        ]);

        $display = ['type_modification' => self::TYPES[$data['type_modification']], 'forme_juridique' => strtoupper($data['forme_juridique'])] + $data;

        $sections = [
            'Modification demandée' => FormSubmission::fields($display, [
                'type_modification' => 'Type', 'objet' => 'Description',
            ]),
            'Entreprise' => FormSubmission::fields($display, [
                'denomination' => 'Dénomination actuelle', 'forme_juridique' => 'Forme juridique',
                'capital' => 'Capital actuel (FCFA)', 'nb_associes' => "Nombre d'associés",
                'siege' => 'Siège social', 'ville' => 'Ville',
            ]),
            'Contact' => FormSubmission::fields($data, [
                'nom' => 'Nom', 'email' => 'E-mail', 'telephone' => 'Téléphone',
            ]),
        ];

        $result = $forms->handle(
            type: 'modification',
            data: $data,
            teamView: 'emails.team_notification',
            teamViewData: ['label' => FormSubmission::TYPES['modification'], 'sections' => $sections],
            subject: 'Nouvelle demande de modification — ' . $data['denomination'],
            persist: fn () => ModificationEntreprise::create([
                'forme_juridique'      => $data['forme_juridique'],
                'denomination_sociale' => $data['denomination'],
                'capital_social'       => $data['capital'],
                'nombre_associes'      => $data['nb_associes'],
                'objet_social'         => $data['objet'],
                'siege_social'         => $data['siege'],
                'ville'                => $data['ville'],
                'type_modification'    => $data['type_modification'],
                'description'          => $data['objet'],
                'nom_demandeur'        => $data['nom'],
                'email'                => $data['email'],
                'telephone'            => $data['telephone'],
                'statut'               => 'en_attente',
                'date_demande'         => now(),
                'user_id'              => auth()->id(),
            ]),
            clientEmail: $data['email'],
            clientName: $data['nom'],
            summary: $sections['Modification demandée'] + ['Entreprise' => $data['denomination']],
        );

        if (! $result->received()) {
            return back()->withInput()->with('error', "Votre demande n'a pas pu être transmise. Réessayez dans quelques minutes ou appelez-nous.");
        }

        return back()->with('success', 'Votre demande de modification est bien reçue. Un e-mail de confirmation vous a été envoyé ; nous vous contactons sous 48 h.');
    }
}
