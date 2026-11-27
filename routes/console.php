<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
