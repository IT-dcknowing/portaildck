<?php

namespace App\Services;

use App\Mail\ClientConfirmationMail;
use App\Support\Journal;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Chaîne unique de traitement des formulaires du portail.
 *
 * 1. Enregistre la demande en base (si une sauvegarde est fournie).
 * 2. Envoie la notification à l'équipe DC-KNOWING (réponse directe au client).
 * 3. Envoie l'e-mail de confirmation au client.
 *
 * Une étape qui échoue est journalisée sans bloquer les suivantes : une panne
 * de base de données ne doit jamais faire perdre une demande. La demande est
 * considérée comme reçue si elle a été enregistrée OU transmise à l'équipe.
 */
class FormSubmission
{
    /** Libellés lisibles des types de demande. */
    public const TYPES = [
        'cga'          => 'Adhésion CGA',
        'creation'     => "Création d'entreprise",
        'modification' => "Modification d'entreprise",
        'radiation'    => "Radiation d'entreprise",
        'contact'      => 'Demande de contact',
        'formation'    => 'Pré-inscription formation',
        'devis'        => 'Demande de devis',
        'evenement'    => 'Inscription à un événement',
    ];

    /**
     * @param  string         $type          Clé de self::TYPES
     * @param  array          $data          Données validées
     * @param  string         $teamView      Gabarit de l'e-mail équipe
     * @param  array          $teamViewData  Variables passées au gabarit équipe
     * @param  string         $subject       Objet de l'e-mail équipe
     * @param  callable|null  $persist       Sauvegarde en base (facultative)
     * @param  string|null    $clientEmail   Adresse du client pour la confirmation
     * @param  string|null    $clientName    Nom du client (formule d'appel)
     * @param  array          $summary       Récapitulatif [libellé => valeur] montré au client
     * @param  Mailable|null  $clientMail    E-mail client sur mesure (ex. ticket CGA avec PDF) à la place de l'accusé de réception
     * @param  array|false    $demande       Options de conservation dans le module « Demandes » (voir EnregistreurDemandes), false pour ne rien conserver
     * @param  bool           $confirmerClient false : pas d'accusé de réception immédiat (le client reçoit un e-mail dédié plus tard, ex. formalisation)
     */
    public function handle(
        string $type,
        array $data,
        string $teamView,
        array $teamViewData,
        string $subject,
        ?callable $persist = null,
        ?string $clientEmail = null,
        ?string $clientName = null,
        array $summary = [],
        ?Mailable $clientMail = null,
        array|false $demande = [],
        bool $confirmerClient = true
    ): FormSubmissionResult {
        $result = new FormSubmissionResult();

        // 1. Base de données
        $origine = null;
        if ($persist) {
            try {
                $origine = $persist();
                $result->persisted = true;
            } catch (Throwable $e) {
                Log::error("[Formulaire {$type}] Enregistrement impossible : " . $e->getMessage(), ['data' => $data]);
                Journal::technique('formulaire.enregistrement', 'erreur', EnregistreurDemandes::messageSansDonnees($e), ['formulaire' => $type]);
            }
        }

        // 1 bis. Conservation intégrale de la soumission (back-office, module « Demandes ») : n'échoue jamais.
        if ($demande !== false) {
            $result->demande = app(EnregistreurDemandes::class)->enregistrer($type, $data, $demande + ['origine' => $origine]);
        }

        // 2. Équipe DC-KNOWING
        try {
            $recipients = config('dck.notify_recipients');
            Mail::send($teamView, $teamViewData, function ($mail) use ($recipients, $subject, $clientEmail, $clientName) {
                $mail->to($recipients)->subject($subject);
                if ($clientEmail) {
                    $mail->replyTo($clientEmail, $clientName);
                }
            });
            $result->teamNotified = true;
            Log::info("[Formulaire {$type}] Notification équipe envoyée.", ['to' => $recipients]);
        } catch (Throwable $e) {
            Log::error("[Formulaire {$type}] Notification équipe impossible : " . $e->getMessage(), ['data' => $data]);
            Journal::technique('formulaire.notification', 'erreur', EnregistreurDemandes::messageSansDonnees($e), ['formulaire' => $type]);
        }

        // 3. Confirmation au client
        if ($confirmerClient && $clientEmail && $result->received()) {
            try {
                Mail::to($clientEmail, $clientName)->send(
                    $clientMail ?? new ClientConfirmationMail($type, $clientName, $summary)
                );
                $result->clientConfirmed = true;
                Log::info("[Formulaire {$type}] Confirmation envoyée au client {$clientEmail}.");
            } catch (Throwable $e) {
                Log::error("[Formulaire {$type}] Confirmation client impossible : " . $e->getMessage());
            }
        }

        return $result;
    }

    /**
     * Transforme des données en lignes [libellé => valeur] en ignorant les vides.
     */
    public static function fields(array $data, array $labels): array
    {
        $rows = [];
        foreach ($labels as $key => $label) {
            $value = $data[$key] ?? null;
            if (is_array($value)) {
                $value = implode(', ', array_filter($value));
            }
            if ($value === null || $value === '') {
                continue;
            }
            $rows[$label] = (string) $value;
        }

        return $rows;
    }
}
