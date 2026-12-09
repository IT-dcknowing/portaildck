<?php

namespace App\Http\Controllers;

use App\Models\Client_CGA;
use App\Services\FormSubmission;
use Illuminate\Http\Request;

class CGAController extends Controller
{
    /** Libellés des champs du formulaire d'adhésion, par étape. */
    private const SECTIONS = [
        'Entreprise' => [
            'entreprise' => 'Raison sociale', 'statut' => 'Forme juridique', 'capital' => 'Capital social (FCFA)',
            'rccm' => 'N° RCCM', 'num_contribuable' => 'N° compte contribuable', 'siege' => 'Siège social',
        ],
        'Dirigeant' => [
            'nom' => 'Nom & prénoms', 'representant_legal' => 'Fonction', 'email' => 'E-mail',
            'telephone' => 'Téléphone', 'ville' => 'Nationalité',
        ],
        'Expert-comptable actuel' => [
            'cabinet_compta' => 'Cabinet', 'email_compta' => 'E-mail du cabinet', 'tel_compta' => 'Téléphone du cabinet',
        ],
        'Activité' => [
            'secteur' => "Secteur d'activité", 'activites' => 'Description', 'debut_activite' => "Début d'activité",
            'chiffre_affaire' => "Chiffre d'affaires dernier exercice (FCFA)",
        ],
        'Fiscal' => [
            'type_regime' => "Régime d'imposition", 'tva' => 'Assujetti à la TVA', 'exercice' => 'Exercice comptable',
        ],
        'Social' => [
            'effectif' => 'Nombre de salariés', 'cnps' => 'Immatriculé CNPS', 'cnps_num' => 'N° CNPS employeur',
        ],
        'Observations' => ['message' => 'Message'],
    ];

    /** Libellés lisibles des valeurs des listes déroulantes (pour les e-mails). */
    private const CHOICES = [
        'secteur' => [
            'commerce' => 'Commerce général', 'services' => 'Prestation de services', 'btp' => 'BTP & Construction',
            'transport' => 'Transport & Logistique', 'industrie' => 'Industrie & Production',
            'agriculture' => 'Agriculture & Agro-industrie', 'tech' => 'Technologie & Digital',
            'sante' => 'Santé & Pharmacie', 'education' => 'Éducation & Formation', 'autre' => 'Autre',
        ],
        'type_regime' => [
            'reel_normal' => 'Réel normal', 'reel_simplifie' => 'Réel simplifié', 'synthetique' => 'Impôt synthétique',
            'micro' => 'Micro-entreprise', 'ne_sait_pas' => 'Ne sait pas',
        ],
        'tva' => ['oui' => 'Oui', 'non' => 'Non', 'ne_sait_pas' => 'Ne sait pas'],
        'exercice' => ['01-12' => 'Janvier → Décembre', '04-03' => 'Avril → Mars', '07-06' => 'Juillet → Juin', 'autre' => 'Autre'],
        'cnps' => ['oui' => 'Oui', 'non' => 'Non', 'en_cours' => 'En cours'],
    ];

    public function index()
    {
        return view('CGA');
    }

    public function store(Request $request, FormSubmission $forms)
    {
        $data = $request->validate([
            // Obligatoires (marqués * dans le formulaire)
            'entreprise'         => 'required|string|max:255',
            'statut'             => 'required|string|max:100',
            'capital'            => 'required|numeric|min:0',
            'rccm'               => 'required|string|max:100',
            'siege'              => 'required|string|max:255',
            'nom'                => 'required|string|max:255',
            'representant_legal' => 'required|string|max:255',
            'email'              => 'required|email|max:255',
            'telephone'          => 'required|string|max:30',
            'secteur'            => 'required|string|max:100',
            'type_regime'        => 'required|string|max:100',
            // Facultatifs
            'num_contribuable'   => 'nullable|string|max:100',
            'ville'              => 'nullable|string|max:100',
            'cabinet_compta'     => 'nullable|string|max:255',
            'email_compta'       => 'nullable|email|max:255',
            'tel_compta'         => 'nullable|string|max:30',
            'activites'          => 'nullable|string|max:5000',
            'debut_activite'     => 'nullable|date',
            'chiffre_affaire'    => 'nullable|numeric|min:0',
            'tva'                => 'nullable|string|max:20',
            'exercice'           => 'nullable|string|max:20',
            'effectif'           => 'nullable|integer|min:0',
            'cnps'               => 'nullable|string|max:20',
            'cnps_num'           => 'nullable|string|max:100',
            'message'            => 'nullable|string|max:5000',
        ], [], $this->attributeNames());

        // Version lisible pour les e-mails (les codes restent tels quels en base).
        $display = $data;
        foreach (self::CHOICES as $field => $choices) {
            if (isset($display[$field])) {
                $display[$field] = $choices[$display[$field]] ?? $display[$field];
            }
        }
        foreach (['capital', 'chiffre_affaire'] as $field) {
            if (isset($display[$field]) && is_numeric($display[$field])) {
                $display[$field] = number_format((float) $display[$field], 0, ',', ' ');
            }
        }

        $sections = [];
        foreach (self::SECTIONS as $title => $labels) {
            $sections[$title] = FormSubmission::fields($display, $labels);
        }

        $result = $forms->handle(
            type: 'cga',
            data: $data,
            teamView: 'emails.team_notification',
            teamViewData: ['label' => FormSubmission::TYPES['cga'], 'sections' => $sections],
            subject: 'Nouvelle adhésion CGA : ' . $data['entreprise'],
            persist: fn () => Client_CGA::create($data),
            clientEmail: $data['email'],
            clientName: $data['nom'],
            summary: FormSubmission::fields($display, [
                'entreprise' => 'Entreprise', 'statut' => 'Forme juridique', 'rccm' => 'RCCM',
                'type_regime' => 'Régime fiscal', 'telephone' => 'Téléphone',
            ]),
        );

        if (! $result->received()) {
            return back()->withInput()->with('error', "Votre demande n'a pas pu être transmise. Réessayez dans quelques minutes ou appelez-nous.");
        }

        return back()->with('success', 'Votre demande d\'adhésion au CGA est bien reçue. Un e-mail de confirmation vous a été envoyé ; nous vous contactons sous 48 h.');
    }

    private function attributeNames(): array
    {
        $names = [];
        foreach (self::SECTIONS as $labels) {
            foreach ($labels as $key => $label) {
                $names[$key] = mb_strtolower($label);
            }
        }

        return $names;
    }
}
