<?php

namespace App\Http\Controllers;

use App\Services\ReponsesEntrantes;
use App\Support\EmailEntrant;
use App\Support\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Point d'entrée HTTP des e-mails reçus (fournisseur de messagerie : Brevo,
 * Mailgun, Postmark… via un petit adaptateur, ou tout script maison).
 * Format documenté dans docs/creation/reception-emails.md. Protégé par le
 * secret DCK_INBOUND_WEBHOOK_SECRET (en-tête X-Webhook-Secret ou paramètre
 * « secret ») ; désactivé (404) tant que le secret est vide.
 */
class WebhookEmailEntrantController extends Controller
{
    public function recevoir(Request $request, ReponsesEntrantes $reponses): JsonResponse
    {
        $secret = (string) config('creation.reception.webhook_secret', '');
        abort_if($secret === '', 404);
        $fourni = (string) ($request->header('X-Webhook-Secret') ?? $request->query('secret') ?? $request->input('secret', ''));
        if (! hash_equals($secret, $fourni)) {
            Journal::technique('creation.webhook', 'echec', 'Appel du webhook e-mail refusé (secret invalide).');

            return response()->json(['statut' => 'refuse'], 401);
        }

        $donnees = $request->except(['secret', 'attachments']);
        if (! filter_var(EmailEntrant::adresse((string) ($donnees['from'] ?? ''))[0], FILTER_VALIDATE_EMAIL)) {
            return response()->json(['statut' => 'invalide', 'erreur' => 'Champ « from » absent ou invalide.'], 422);
        }
        $donnees['attachments'] = array_filter((array) $request->input('attachments', []), 'is_array'); // base64 (JSON ou champs)

        $fichiers = [];
        foreach ((array) $request->file('attachments', []) as $f) {
            if ($f instanceof UploadedFile && $f->isValid()) {
                $fichiers[] = ['nom' => $f->getClientOriginalName(), 'mime' => $f->getClientMimeType(), 'contenu' => (string) file_get_contents($f->getRealPath()), 'integree' => false];
            }
        }

        try {
            $resultat = $reponses->traiter(EmailEntrant::depuisTableau($donnees, $fichiers), 'webhook');
        } catch (Throwable $e) {
            Journal::technique('creation.webhook', 'erreur', 'E-mail reçu par webhook non traité : '.class_basename($e));

            return response()->json(['statut' => 'erreur'], 500);
        }

        return response()->json(array_filter([
            'statut' => $resultat['statut'],
            'raison' => $resultat['raison'] ?? null,
            'reference' => isset($resultat['dossier']) ? $resultat['dossier']->reference : null,
        ]));
    }
}
