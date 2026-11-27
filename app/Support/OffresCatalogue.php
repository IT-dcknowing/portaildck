<?php

namespace App\Support;

/**
 * Catalogue des offres de l'accueil (config/offres_catalogue.php).
 * Sert à la fois au rendu HTML côté serveur et aux données lues par le JS.
 */
class OffresCatalogue
{
    /** Offres prêtes pour le JS : ctaRoute devient ctaUrl (comme l'ancien OFFRES_DATA). */
    public static function offres(): array
    {
        return array_map(function (array $o) {
            if (! empty($o['ctaRoute'])) {
                $o['ctaUrl'] = route($o['ctaRoute']);
            }
            unset($o['ctaRoute']);

            return $o;
        }, config('offres_catalogue.offres', []));
    }

    /** Ordre d'affichage de l'onglet « Tous » : les 3 formules, puis le reste. */
    public static function ordreAffichage(): array
    {
        $ids = config('offres_catalogue.formules_ids', []);
        $offres = self::offres();

        return array_merge(
            array_values(array_filter($offres, fn ($o) => in_array($o['id'], $ids, true))),
            array_values(array_filter($offres, fn ($o) => ! in_array($o['id'], $ids, true))),
        );
    }

    /** Montant au format fr-FR du navigateur (espace fine insécable entre milliers). */
    public static function montant(int $n): string
    {
        return number_format($n, 0, ',', "\u{202F}");
    }

    /** Libellé de prix : [valeur, unité|null], identique au rendu JS. */
    public static function prix(array $o): array
    {
        $min = (int) ($o['prixMin'] ?? 0);
        $max = (int) ($o['prixMax'] ?? 0);

        if ($min === 0 && $max === 0) {
            return ['Sur devis', null];
        }
        if ($max > 0 && $min !== $max) {
            return [self::montant($min) . ' – ' . self::montant($max), $o['unite']];
        }

        return ['Dès ' . self::montant($min), $o['unite']];
    }

    /** Données passées au JS de la page (grille, formules, fidélité). */
    public static function pourJs(): array
    {
        return [
            'offres' => self::offres(),
            'formulesIds' => config('offres_catalogue.formules_ids', []),
            'grille' => config('offres_catalogue.grille', []),
            'grilleFormules' => config('offres_catalogue.grille_formules', []),
            'grilleNote' => config('offres_catalogue.grille_note', ''),
            'fidelite' => config('offres_catalogue.fidelite', []),
        ];
    }
}
