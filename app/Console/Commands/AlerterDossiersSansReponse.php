<?php

namespace App\Console\Commands;

use App\Services\CreationDossiers;
use App\Support\Journal;
use Illuminate\Console\Command;

/**
 * Prévient le cabinet des prospects sans réponse depuis N jours
 * (config creation.alerte_sans_reponse_jours). Le prospect n'est jamais relancé automatiquement.
 */
class AlerterDossiersSansReponse extends Command
{
    protected $signature = 'creation:alerter-sans-reponse';

    protected $description = 'Prévient le cabinet des demandes de formalisation restées sans réponse du prospect';

    public function handle(CreationDossiers $dossiers): int
    {
        $n = $dossiers->alerterSansReponse();
        if ($n) {
            Journal::technique('creation.sans_reponse', 'succes', "{$n} dossier(s) sans réponse signalé(s) au cabinet.");
        }
        $this->info("{$n} dossier(s) signalé(s).");

        return self::SUCCESS;
    }
}
