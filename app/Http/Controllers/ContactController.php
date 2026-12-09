<?php

namespace App\Http\Controllers;

use App\Services\FormSubmission;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function submit(Request $request, FormSubmission $forms)
    {
        $data = $this->validateJson($request, [
            'nom'        => 'required|string|max:255',
            'email'      => 'required|email|max:255',
            'telephone'  => 'nullable|string|max:50',
            'entreprise' => 'nullable|string|max:255',
            'service'    => 'nullable|string|max:255',
            'besoin'     => 'nullable|string|max:5000',
        ], ['nom' => 'nom', 'email' => 'e-mail', 'besoin' => 'besoin']);

        $rows = FormSubmission::fields($data, [
            'nom' => 'Nom', 'email' => 'E-mail', 'telephone' => 'Téléphone',
            'entreprise' => 'Entreprise', 'service' => 'Service souhaité', 'besoin' => 'Besoin',
        ]);

        $result = $forms->handle(
            type: 'contact',
            data: $data,
            teamView: 'emails.team_notification',
            teamViewData: ['label' => FormSubmission::TYPES['contact'], 'sections' => ['Demande' => $rows]],
            subject: 'Nouvelle demande de contact : ' . $data['nom'],
            clientEmail: $data['email'],
            clientName: $data['nom'],
            summary: FormSubmission::fields($data, ['entreprise' => 'Entreprise', 'service' => 'Service souhaité', 'besoin' => 'Votre message']),
        );

        return $this->jsonResult($result->received(), 'Votre demande a été envoyée avec succès.');
    }
}
