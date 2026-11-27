<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Lecture des actualités et événements déclarés dans config/actualites.php.
 */
class Actualites
{
    public const FUSEAU = 'Africa/Abidjan';

    /** Toutes les entrées, enrichies de leur statut, les plus récentes d'abord. */
    public static function toutes(): Collection
    {
        $maintenant = now(self::FUSEAU);

        return collect(config('actualites', []))
            ->map(function (array $a) use ($maintenant) {
                $a['statut'] = 'publie';
                if (($a['type'] ?? null) === 'evenement') {
                    $debut = Carbon::parse($a['debut'], self::FUSEAU);
                    $fin   = Carbon::parse($a['fin'], self::FUSEAU);
                    $a['statut'] = $maintenant->lt($debut) ? 'a_venir' : ($maintenant->lte($fin) ? 'en_cours' : 'termine');
                }
                $a['date_tri'] = $a['debut'] ?? $a['publie_le'];

                return $a;
            })
            // Événements à venir / en cours d'abord, puis le reste du plus récent au plus ancien.
            ->sortBy([
                fn ($a, $b) => (int) ($a['statut'] === 'termine') <=> (int) ($b['statut'] === 'termine'),
                fn ($a, $b) => strcmp($b['date_tri'], $a['date_tri']),
            ])
            ->values();
    }

    public static function trouver(string $slug): ?array
    {
        return self::toutes()->firstWhere('slug', $slug);
    }

    /** Événement à annoncer sur l'accueil : en cours en priorité, sinon le prochain. */
    public static function aAnnoncer(): ?array
    {
        $actifs = self::toutes()->whereIn('statut', ['en_cours', 'a_venir']);

        return $actifs->firstWhere('statut', 'en_cours')
            ?? $actifs->sortBy('debut')->first();
    }

    public static function libelleStatut(string $statut): string
    {
        return [
            'a_venir'  => 'À venir',
            'en_cours' => 'En cours',
            'termine'  => 'Terminé',
            'publie'   => 'Actualité',
        ][$statut] ?? '';
    }

    /** « 16, 17 et 18 décembre » */
    public static function datesCourtes(array $e): string
    {
        $dates = collect($e['jours'] ?? [])->pluck('date');
        $texte = $dates->count() > 1
            ? $dates->slice(0, -1)->implode(', ') . ' et ' . $dates->last()
            : $dates->first();

        return trim($texte . ' ' . mb_strtolower($e['mois'] ?? ''));
    }

    /** « 16, 17 et 18 déc. » — pour le bandeau de l'accueil. */
    public static function datesAbregees(array $e): string
    {
        $mois = mb_strtolower(mb_substr($e['mois'] ?? '', 0, 3));
        $dates = collect($e['jours'] ?? [])->pluck('date');
        $texte = $dates->count() > 1 ? $dates->slice(0, -1)->implode(', ') . ' et ' . $dates->last() : $dates->first();

        return trim($texte . ' ' . ($mois ? $mois . '.' : ''));
    }
}
