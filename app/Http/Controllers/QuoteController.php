<?php

namespace App\Http\Controllers;

use App\Services\CreationDossiers;
use App\Services\CreationEspaceClient;
use App\Services\FormSubmission;
use Illuminate\Http\Request;

class QuoteController extends Controller
{
    /**
     * Demande de devis : depuis la page d'accueil (« Mes devis ») et depuis /nos-offres.
     * Un devis « Assistance à la formalisation » ouvre aussi un dossier de création
     * (pièces, paiement, espace de suivi) : la réponse donne sa référence et son lien.
     */
    public function submit(Request $request, FormSubmission $forms, CreationEspaceClient $espace)
    {
        $data = $this->validateJson($request, [
            'client'        => 'required|string|max:255',
            'email'         => 'required|email|max:255',
            'tel'           => 'nullable|string|max:50',
            'entreprise'    => 'nullable|string|max:255',
            'forme'         => 'nullable|string|max:100',
            'siret'         => 'nullable|string|max:100',
            'offre'         => 'nullable|string|max:255',
            'offre_id'      => 'nullable|string|max:100',
            'categorie'     => 'nullable|string|max:100',
            'objet'         => 'nullable|string|max:5000',
            'dateDemarrage' => 'nullable|string|max:50',
            'montant'       => 'nullable|numeric|min:0',
            'unite'         => 'nullable|string|max:50',
            'id'            => 'nullable|string|max:50',
            'date'          => 'nullable|string|max:50',
        ], ['client' => 'nom', 'email' => 'e-mail']);

        $result = $forms->handle(
            type: 'devis',
            data: $data,
            teamView: 'emails.quote_request',
            teamViewData: ['devis' => $data],
            subject: 'Nouvelle demande de devis : ' . ($data['offre'] ?? $data['client']),
            clientEmail: $data['email'],
            clientName: $data['client'],
            summary: FormSubmission::fields(
                $data + ['montant_fmt' => ! empty($data['montant']) ? number_format($data['montant'], 0, ',', ' ') . ' FCFA HT' : null],
                ['id' => 'Référence', 'offre' => 'Offre', 'entreprise' => 'Entreprise', 'montant_fmt' => 'Montant indicatif']
            ),
        );

        if (! $result->received()) {
            return $this->jsonResult(false, '');
        }

        $reponse = ['success' => true, 'message' => 'Votre demande de devis a été envoyée avec succès.'];
        if (CreationEspaceClient::estDevisFormalisation($data)
            && ($dossier = $espace->creerDepuisDevis($data, $result->demande?->id))) {
            $espace->ouvrirSession($request, $dossier);
            $reponse['dossier'] = ['reference' => $dossier->reference, 'suivi_url' => CreationDossiers::lienSuivi($dossier)];
            $reponse['message'] = 'Votre demande est envoyée. Votre dossier de création '.$dossier->reference.' est ouvert : suivez-le depuis « Mes devis ».';
        }

        return response()->json($reponse);
    }
}
