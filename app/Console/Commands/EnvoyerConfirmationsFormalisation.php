<?php

namespace App\Console\Commands;

use App\Services\CreationDossiers;
use App\Support\Journal;
use Illuminate\Console\Command;

/**
 * E-mail de confirmation des demandes de formalisation, 5 minutes après la demande
 * (planifié chaque minute dans routes/console.php ; aucun worker de file d'attente).
 * Un verrou atomique par dossier garantit un seul envoi, même en parallèle.
 */
class EnvoyerConfirmationsFormalisation extends Command
{
    protected $signature = 'creation:envoyer-confirmations';

    protected $description = 'Envoie les e-mails de confirmation des demandes de formalisation arrivés à échéance';

    public function handle(CreationDossiers $dossiers): int
    {
        $bilan = $dossiers->envoyerConfirmationsDues();
        if ($bilan['envoyes'] || $bilan['echecs']) {
            Journal::technique('creation.confirmations', $bilan['echecs'] ? 'erreur' : 'succes',
                "{$bilan['envoyes']} confirmation(s) envoyée(s), {$bilan['echecs']} échec(s).");
        }
        $this->info("{$bilan['envoyes']} confirmation(s) envoyée(s), {$bilan['echecs']} échec(s).");

        return self::SUCCESS;
    }
}
