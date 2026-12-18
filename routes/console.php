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

// Demandes de formalisation suivies par e-mail (docs/creation/automatisation-formalisation.md).
// E-mail de confirmation 5 minutes après la demande : vérifié chaque minute (pas de file d'attente).
Schedule::command('creation:envoyer-confirmations')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->onOneServer();

// Réponses des prospects : relève IMAP (sans effet tant que DCK_INBOUND_IMAP_PASSWORD est vide).
Schedule::command('creation:relever-reponses')
    ->everyFiveMinutes()
    ->withoutOverlapping(15)
    ->onOneServer();

// Prospects sans réponse depuis 5 jours : le cabinet est prévenu (aucune relance automatique du prospect).
Schedule::command('creation:alerter-sans-reponse')
    ->dailyAt('08:41')
    ->timezone('Africa/Abidjan')
    ->withoutOverlapping()
    ->onOneServer();
