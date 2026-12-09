<?php

namespace App\Http\Controllers;

use App\Services\FormSubmission;
use Illuminate\Http\Request;

class FormationController extends Controller
{
    public function submit(Request $request, FormSubmission $forms)
    {
        $data = $this->validateJson($request, [
            'nom'       => 'required|string|max:255',
            'email'     => 'required|email|max:255',
            'telephone' => 'required|string|max:50',
            'ville'     => 'required|string|max:100',
            'formation' => 'required|string|max:255',
            'message'   => 'nullable|string|max:2000',
        ], ['nom' => 'nom', 'email' => 'e-mail', 'telephone' => 'téléphone', 'formation' => 'formation']);

        $rows = FormSubmission::fields($data, [
            'formation' => 'Formation', 'nom' => 'Nom', 'email' => 'E-mail',
            'telephone' => 'Téléphone', 'ville' => 'Ville', 'message' => 'Message',
        ]);

        $result = $forms->handle(
            type: 'formation',
            data: $data,
            teamView: 'emails.team_notification',
            teamViewData: ['label' => FormSubmission::TYPES['formation'], 'sections' => ['Pré-inscription' => $rows]],
            subject: 'Nouvelle pré-inscription formation : ' . $data['formation'],
            clientEmail: $data['email'],
            clientName: $data['nom'],
            summary: FormSubmission::fields($data, ['formation' => 'Formation', 'ville' => 'Ville']),
        );

        return $this->jsonResult($result->received(), 'Pré-inscription envoyée avec succès.');
    }
}
