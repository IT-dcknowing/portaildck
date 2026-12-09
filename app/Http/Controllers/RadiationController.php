<?php

namespace App\Http\Controllers;

use App\Models\Radiation;
use App\Services\FormSubmission;
use Illuminate\Http\Request;

class RadiationController extends Controller
{
    public function index()
    {
        return view('Radiation-Form');
    }

    public function store(Request $request, FormSubmission $forms)
    {
        $data = $request->validate([
            'company_name'      => 'required|string|max:255',
            'siret'             => 'required|string|max:50',
            'legal_form'        => 'required|string|max:50',
            'custom_legal_form' => 'nullable|required_if:legal_form,other|string|max:100',
            'reason'            => 'required|string|max:5000',
            'date_radiation'    => 'required|date',
            'contact_name'      => 'required|string|max:255',
            'contact_email'     => 'required|email|max:255',
            'contact_phone'     => 'required|string|max:30',
        ], [], [
            'company_name' => "nom de l'entreprise", 'siret' => 'numéro RCCM', 'legal_form' => 'forme juridique',
            'custom_legal_form' => 'forme juridique (précision)', 'reason' => 'motif',
            'date_radiation' => 'date souhaitée', 'contact_name' => 'nom', 'contact_email' => 'e-mail',
            'contact_phone' => 'téléphone',
        ]);

        $data['legal_form'] = $data['legal_form'] === 'other'
            ? ($data['custom_legal_form'] ?? 'Autre')
            : $data['legal_form'];

        $sections = [
            'Entreprise' => FormSubmission::fields($data, [
                'company_name' => 'Entreprise', 'siret' => 'N° RCCM', 'legal_form' => 'Forme juridique',
                'date_radiation' => 'Date souhaitée', 'reason' => 'Motif',
            ]),
            'Contact' => FormSubmission::fields($data, [
                'contact_name' => 'Nom', 'contact_email' => 'E-mail', 'contact_phone' => 'Téléphone',
            ]),
        ];

        $result = $forms->handle(
            type: 'radiation',
            data: $data,
            teamView: 'emails.team_notification',
            teamViewData: ['label' => FormSubmission::TYPES['radiation'], 'sections' => $sections],
            subject: 'Nouvelle demande de radiation : ' . $data['company_name'],
            persist: fn () => Radiation::create([
                'company_name'   => $data['company_name'],
                'siret'          => $data['siret'],
                'legal_form'     => $data['legal_form'],
                'reason'         => $data['reason'],
                'date_radiation' => $data['date_radiation'],
                'contact_name'   => $data['contact_name'],
                'contact_email'  => $data['contact_email'],
                'contact_phone'  => $data['contact_phone'],
                'user_id'        => auth()->id(),
            ]),
            clientEmail: $data['contact_email'],
            clientName: $data['contact_name'],
            summary: $sections['Entreprise'],
        );

        if (! $result->received()) {
            return back()->withInput()->with('error', "Votre demande n'a pas pu être transmise. Réessayez dans quelques minutes ou appelez-nous.");
        }

        return back()->with('success', 'Votre demande de radiation est bien reçue. Un e-mail de confirmation vous a été envoyé ; nous vous contactons sous 48 h.');
    }
}
