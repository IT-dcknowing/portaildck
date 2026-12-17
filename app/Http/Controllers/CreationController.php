<?php

namespace App\Http\Controllers;

use App\Models\Entreprise;
use App\Services\CreationDossiers;
use App\Services\CreationEspaceClient;
use App\Services\FormSubmission;
use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class CreationController extends Controller
{
    public function index()
    {
        return view('Creation');
    }

    /** Formes à associé unique : un seul associé possible. */
    private const FORMES_UNIPERSONNELLES = ['ei', 'sarlu', 'sasu'];

    public function store(Request $request, FormSubmission $forms, CreationDossiers $dossiers, CreationEspaceClient $espace)
    {
        // « snc » : ancienne option encore présente dans des pages en cache, ramenée à « autre ».
        $formes = array_merge(array_keys(config('creation.formes', [])), ['snc']);
        $ei = $request->input('formejuridique') === 'ei';

        $data = $request->validate([
            'formejuridique'  => ['required', 'string', Rule::in($formes)],
            'denomination'    => 'required|string|max:255',
            'capital'         => [$ei ? 'nullable' : 'required', 'numeric', 'min:0'],
            'nombre_associes' => [$ei ? 'nullable' : 'required', 'integer', 'min:1', 'max:500'],
            'objet_social'    => 'required|string|max:5000',
            'nom'             => 'required|string|max:255',
            'siege_social'    => 'required|string|max:255',
            'ville'           => 'required|string|max:100',
            'duree'           => [$ei ? 'nullable' : 'required', 'integer', 'min:1', 'max:99'],
            'email'           => 'required|email|max:255',
            'telephone'       => 'required|string|max:30',
        ], [
            'nombre_associes.max' => "Le nombre d'associés est trop élevé.",
        ], [
            'formejuridique' => 'forme juridique', 'denomination' => $ei ? 'nom commercial' : 'dénomination sociale',
            'nombre_associes' => "nombre d'associés", 'objet_social' => 'objet social',
            'nom' => 'nom du représentant légal', 'siege_social' => $ei ? 'adresse du local' : 'siège social', 'duree' => 'durée',
        ]);

        if (in_array($data['formejuridique'], self::FORMES_UNIPERSONNELLES, true) && (int) ($data['nombre_associes'] ?? 1) > 1) {
            return back()->withInput()->withErrors(['nombre_associes' => "Cette forme n'a qu'un seul associé : choisissez une SARL, une SAS ou une SA pour plusieurs associés."]);
        }
        if ($ei) {
            $data['capital'] = $data['capital'] ?? 0;
            $data['nombre_associes'] = 1;
            $data['duree'] = $data['duree'] ?? 99;
        }

        $libelleForme = config('creation.formes.'.CreationDossiers::normaliserForme($data['formejuridique']), strtoupper($data['formejuridique']));
        $sections = [
            'Société' => FormSubmission::fields(
                ['formejuridique' => $libelleForme] + $data,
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
            subject: 'Nouvelle demande de création : ' . $data['denomination'],
            persist: fn () => Entreprise::create([
                // Colonne historique (sasu, sas, sarl, sa, snc, autre) : EI et SARLU y sont ramenées.
                'forme_juridique'      => ['ei' => 'autre', 'sarlu' => 'sarl'][$data['formejuridique']] ?? $data['formejuridique'],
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

        // Dossier de suivi (pièces, paiement, espace client) : son échec ne fait jamais perdre la demande.
        try {
            [$dossier] = $dossiers->creer([
                'forme' => $data['formejuridique'],
                'denomination' => $data['denomination'],
                'client_nom' => $data['nom'],
                'client_email' => $data['email'],
                'client_telephone' => $data['telephone'],
                'formulaire' => $data,
                'source' => 'formulaire',
                'demande_id' => $result->demande?->id,
            ]);
            $espace->autoriserConfirmation($request, $dossier);
            $espace->ouvrirSession($request, $dossier);

            return redirect()->route('creation.confirmation');
        } catch (Throwable $e) {
            Journal::technique('creation.dossier', 'erreur', 'Dossier de création non ouvert après le formulaire : '.class_basename($e));
        }

        return back()->with('success', 'Votre demande de création est bien reçue. Un e-mail de confirmation vous a été envoyé ; nous vous contactons sous 48 h.');
    }

    /** Page de confirmation : accessible seulement juste après la soumission (session). */
    public function confirmation(Request $request, CreationEspaceClient $espace)
    {
        $dossier = $espace->dossierConfirmation($request);
        if (! $dossier) {
            return redirect()->route('services.creation');
        }

        return response()->view('creation.confirmation', [
            'dossier' => $dossier,
            'contact' => CreationEspaceClient::contact($dossier),
            'lienSuivi' => CreationDossiers::lienSuivi($dossier),
            'seo' => [
                'title' => 'Demande de création reçue | DC-KNOWING',
                'description' => "Votre demande de création d'entreprise est reçue : référence, pièces à fournir selon votre forme juridique, moyens de paiement et suivi du dossier.",
                'robots' => 'noindex,nofollow',
                'canonical' => false,
            ],
        ])->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store']);
    }
}
