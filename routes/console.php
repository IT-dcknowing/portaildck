<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Registre éditorial du centre de ressources (cahier des charges §7.3).
Artisan::command('ressources:registre {--csv : Sortie CSV}', function () {
    $lignes = \App\Support\Ressources::registre()->map(fn ($r) => [
        $r['url'], $r['theme'], $r['auteur'] ?? '—', $r['relecteur'] ?? '—',
        implode(' | ', $r['sources']) ?: '—', $r['derniere_verification'] ?? '—',
        $r['prochaine_revision'] ?? '—', \App\Support\Ressources::STATUTS[$r['statut']] . ($r['visible'] ? '' : ' (non visible)'),
        implode(' ; ', $r['alertes']) ?: 'OK',
    ]);
    $entetes = ['URL', 'Thème', 'Auteur', 'Relecteur', 'Textes cités', 'Dernière vérif.', 'Prochaine révision', 'Statut', 'Alertes'];

    if ($this->option('csv')) {
        $out = fopen('php://output', 'w');
        fputcsv($out, $entetes, ';');
        foreach ($lignes as $l) {
            fputcsv($out, $l, ';');
        }
        fclose($out);

        return;
    }
    $lignes->isEmpty()
        ? $this->info('Aucun article dans ' . config('ressources.dossier'))
        : $this->table($entetes, $lignes->all());
})->purpose('Registre des articles : thème, auteur, sources, vérification, révision, statut');

// Adhésion CGA : relances J+3 et J+7 des tickets non payés, puis « Abandonné » à la date limite.
// Nécessite la tâche cron du serveur : * * * * * php artisan schedule:run (docs/DEPLOIEMENT.md).
Schedule::command('cga:relancer-tickets')
    ->dailyAt('08:17')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();

// Création d'entreprise : relances J+2 et J+5, alerte au conseiller à J+7, casier judiciaire à J+60.
Schedule::command('creation:relancer')
    ->dailyAt('08:41')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();
