<?php

namespace App\Http\Controllers;

use App\Models\InscriptionEvenement;
use App\Services\FormSubmission;
use App\Support\Actualites;
use App\Support\Seo;
use Illuminate\Http\Request;

class ActualitesController extends Controller
{
    public function index()
    {
        return view('actualites.index', [
            'actualites' => Actualites::toutes(),
            'seo'        => Seo::page('actualites.index') + ['canonical' => Seo::url(route('actualites.index', [], false))],
        ]);
    }

    public function show(string $slug)
    {
        $actualite = Actualites::trouver($slug);
        abort_if(! $actualite, 404);

        $estEvenement = ($actualite['type'] ?? null) === 'evenement';

        return view('actualites.show', [
            'a'   => $actualite,
            'seo' => [
                'title'          => Seo::titreActualite($actualite),
                'description'    => $actualite['accroche'],
                'canonical'      => Seo::url(route('actualites.show', $actualite['slug'], false)),
                'type'           => $estEvenement ? 'event' : 'article',
                // Première affiche, en URL absolue sur l'hôte canonique.
                'image'          => isset($actualite['affiches'][0]['src']) ? Seo::url($actualite['affiches'][0]['src']) : null,
                'published_time' => $actualite['publie_le'] ?? null,
                'modified_time'  => $actualite['mis_a_jour'] ?? null,
            ],
        ]);
    }

    /**
     * Inscription à un événement (AJAX) : enregistrement, e-mail à l'équipe,
     * confirmation au participant.
     */
    public function inscrire(Request $request, string $slug, FormSubmission $forms)
    {
        $e = Actualites::trouver($slug);
        abort_if(! $e || ($e['type'] ?? null) !== 'evenement', 404);

        if ($e['statut'] === 'termine') {
            return response()->json(['success' => false, 'message' => 'Cet événement est terminé : les inscriptions sont closes.'], 422);
        }

        $jours = collect($e['jours'] ?? [])->pluck('date')->all();
        $data = $this->validateJson($request, [
            'jour'       => 'required|in:' . implode(',', $jours),
            'nom'        => 'required|string|max:255',
            'email'      => 'required|email|max:255',
            'telephone'  => 'required|string|max:50',
            'entreprise' => 'nullable|string|max:255',
            'message'    => 'nullable|string|max:2000',
        ], ['jour' => 'jour', 'nom' => 'nom', 'email' => 'e-mail', 'telephone' => 'téléphone']);

        $jour = collect($e['jours'])->firstWhere('date', $data['jour']);
        $creneau = "{$jour['jour']} {$jour['date']} " . mb_strtolower($e['mois']) . " à {$jour['heure']}";

        $result = $forms->handle(
            type: 'evenement',
            data: $data,
            teamView: 'emails.team_notification',
            teamViewData: ['label' => 'Inscription : ' . $e['titre'], 'sections' => [
                'Événement'   => ['Événement' => $e['titre'], 'Créneau choisi' => $creneau, 'Lieu' => $e['lieu'] . ', ' . $e['adresse']],
                'Participant' => FormSubmission::fields($data, [
                    'nom' => 'Nom', 'email' => 'E-mail', 'telephone' => 'Téléphone', 'entreprise' => 'Entreprise', 'message' => 'Message',
                ]),
            ]],
            subject: "Inscription {$e['titre']} : {$data['nom']} ({$jour['jour']} {$jour['date']})",
            persist: fn () => InscriptionEvenement::create($data + ['evenement' => $slug]),
            clientEmail: $data['email'],
            clientName: $data['nom'],
            summary: ['Événement' => $e['titre'], 'Créneau' => $creneau, 'Lieu' => $e['lieu'] . ', ' . $e['adresse']],
            demande: ['complements' => ['evenement' => $slug, 'evenement_titre' => $e['titre'], 'creneau' => $creneau]],
        );

        return $this->jsonResult($result->received(), "Votre place est réservée pour le {$creneau}.");
    }
}
