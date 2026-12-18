<?php

namespace App\Http\Controllers;

use App\Services\CreationDossiers;
use App\Services\FormSubmission;
use Illuminate\Http\Request;

class QuoteController extends Controller
{
    /**
     * Demande de devis : depuis la page d'accueil (« Mes devis ») et depuis /nos-offres.
     * Un devis « Assistance à la formalisation » ouvre aussi, sans rien changer pour le
     * visiteur, un dossier suivi par e-mail (docs/creation/automatisation-formalisation.md).
     */
    public function submit(Request $request, FormSubmission $forms, CreationDossiers $dossiers)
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

        $prestation = CreationDossiers::prestationDuDevis($data);
        $resume = FormSubmission::fields(
            $data + ['montant_fmt' => ! empty($data['montant']) ? number_format($data['montant'], 0, ',', ' ') . ' FCFA HT' : null],
            ['id' => 'Référence', 'offre' => 'Offre', 'entreprise' => 'Entreprise', 'montant_fmt' => 'Montant indicatif']
        );

        $result = $forms->handle(
            type: 'devis',
            data: $data,
            teamView: 'emails.quote_request',
            teamViewData: ['devis' => $data],
            subject: 'Nouvelle demande de devis : ' . ($data['offre'] ?? $data['client']),
            clientEmail: $data['email'],
            clientName: $data['client'],
            summary: $resume,
            confirmerClient: $prestation === null,
        );

        // Formalisation : dossier suivi par e-mail ; accusé de réception habituel s'il ne peut pas être ouvert.
        if ($prestation && $result->received()) {
            $dossier = $dossiers->ouvrir($prestation, [
                'source' => 'devis',
                'devis_reference' => $data['id'] ?? null,
                'demande_id' => $result->demande?->id,
                'forme' => $data['forme'] ?? null,
                'denomination' => $data['entreprise'] ?? null,
                'client_nom' => $data['client'],
                'client_email' => $data['email'],
                'client_telephone' => $data['tel'] ?? null,
                'formulaire' => $data,
            ]);
            if (! $dossier) {
                CreationDossiers::accuseDeRepli('devis', $data['email'], $data['client'], $resume);
            }
        }

        return $this->jsonResult($result->received(), 'Votre demande de devis a été envoyée avec succès.');
    }
}
