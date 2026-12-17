<?php

namespace App\Console\Commands;

use App\Services\CreationBackOffice;
use App\Support\Journal;
use Illuminate\Console\Command;

/**
 * Dossiers de création (spécification §5) : relances e-mail à J+2 et J+5 quand le
 * dossier attend le client (informations, paiement ou pièces), alerte au conseiller
 * à J+7 (une fois), relance du casier judiciaire 60 jours après l'immatriculation.
 * Idempotente ; planifiée chaque jour dans routes/console.php.
 */
class RelancerDossiersCreation extends Command
{
    protected $signature = 'creation:relancer {--simulation : Affiche ce qui serait envoyé, sans rien envoyer ni enregistrer}';

    protected $description = 'Relance les clients des dossiers de création (J+2, J+5), alerte le conseiller (J+7) et relance le casier judiciaire (J+60)';

    public function handle(CreationBackOffice $bo): int
    {
        $simulation = (bool) $this->option('simulation');
        $actions = $bo->relancer($simulation);

        if ($actions === []) {
            $this->info('Aucune relance à envoyer.');
        } else {
            $this->table(['Dossier', 'Action', 'Détail'], array_map(fn ($a) => [$a['reference'], $a['action'], $a['detail']], $actions));
        }
        $compte = array_count_values(array_column($actions, 'action'));
        $resume = sprintf('%d relance(s), %d alerte(s) conseiller, %d relance(s) casier%s.',
            $compte['relance'] ?? 0, $compte['alerte_conseiller'] ?? 0, $compte['relance_casier'] ?? 0, $simulation ? ' (simulation)' : '');
        $this->line($resume);
        if (! $simulation && $actions !== []) {
            Journal::technique('creation.relances', 'succes', $resume);
        }

        return self::SUCCESS;
    }
}
