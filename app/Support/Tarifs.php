<?php

namespace App\Support;

use App\Models\FeeSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Source unique des prix (table fee_settings, document du 9 décembre 2026).
 *
 * Lecture mise en cache, cache vidé à chaque écriture (FeeSetting::saved).
 * Aucun montant n'est écrit dans les vues ni dans le JavaScript : tout passe
 * par cette classe (le JS reçoit les paramètres par @json).
 */
class Tarifs
{
    private const CACHE = 'dck.tarifs.v1';

    /** Paramètres du calcul de l'adhésion CGA (clé exposée => clé fee_settings). */
    private const CGA = [
        'droit_adhesion' => 'cga.droit_adhesion',
        'socle_mensuel' => 'socle.mensuel',
        'mois_avance' => 'socle.mois_avance',
        'cotisation_forfait' => 'cga.cotisation_forfait',
        'cotisation_seuil_ca' => 'cga.cotisation_seuil_ca',
        'cotisation_taux' => 'cga.cotisation_taux',
        'plafond_eligibilite_ca' => 'cga.plafond_eligibilite_ca',
        'ticket_validite_jours' => 'cga.ticket_validite_jours',
    ];

    /** Tous les paramètres, indexés par clé : [cle, valeur typée, type, libelle, groupe, unite, note]. */
    public static function tous(): Collection
    {
        $lignes = Cache::rememberForever(self::CACHE, fn () => FeeSetting::query()
            ->orderBy('ordre')->orderBy('cle')->get()
            ->map(fn (FeeSetting $s) => [
                'cle' => $s->cle,
                'valeur' => $s->valeurTypee(),
                'type' => $s->type,
                'libelle' => $s->libelle,
                'groupe' => $s->groupe,
                'unite' => $s->unite,
                'note' => $s->note,
                'mis_a_jour' => optional($s->updated_at)->toIso8601String(),
            ])->keyBy('cle')->all());

        return collect($lignes);
    }

    /** Valeur typée d'un paramètre ; erreur explicite s'il manque (jamais de valeur inventée). */
    public static function get(string $cle): int|float|string
    {
        $ligne = self::tous()->get($cle);
        if ($ligne === null) {
            throw new RuntimeException("Paramètre de prix absent de fee_settings : {$cle}");
        }

        return $ligne['valeur'];
    }

    /** Modifie un paramètre (back-office, lots suivants) ; le cache est vidé. */
    public static function definir(string $cle, int|float|string $valeur): void
    {
        $s = FeeSetting::where('cle', $cle)->firstOrFail();
        $s->valeur = (string) $valeur;
        $s->save();
    }

    public static function oublier(): void
    {
        Cache::forget(self::CACHE);
    }

    /** Paramètres du calcul CGA, transmis tels quels au JavaScript. */
    public static function parametresCga(): array
    {
        return array_map(fn ($cle) => self::get($cle), self::CGA);
    }

    /**
     * Calcul de l'adhésion (§2, « Calcul automatique ») pour un chiffre d'affaires.
     * Cotisation : forfait si CA ≤ seuil, sinon taux × CA ; mensuelle = annuelle ÷ 12.
     */
    public static function calculCga(int $chiffreAffaires): array
    {
        $p = self::parametresCga();
        $annuelle = $chiffreAffaires <= $p['cotisation_seuil_ca']
            ? (int) $p['cotisation_forfait']
            : (int) round($chiffreAffaires * $p['cotisation_taux'] / 100);
        $socleAvance = (int) $p['socle_mensuel'] * (int) $p['mois_avance'];

        return [
            'chiffre_affaires' => $chiffreAffaires,
            'eligible' => $chiffreAffaires <= $p['plafond_eligibilite_ca'],
            'plafond_eligibilite_ca' => (int) $p['plafond_eligibilite_ca'],
            'droit_adhesion' => (int) $p['droit_adhesion'],
            'socle_mensuel' => (int) $p['socle_mensuel'],
            'mois_avance' => (int) $p['mois_avance'],
            'socle_avance' => $socleAvance,
            'total_entree' => (int) $p['droit_adhesion'] + $socleAvance,
            'cotisation_annuelle' => $annuelle,
            'cotisation_mensuelle' => (int) round($annuelle / 12),
            'cotisation_forfaitaire' => $chiffreAffaires <= $p['cotisation_seuil_ca'],
        ];
    }

    /** Additif « frais hors honoraires » : [libellé => prix lisible], depuis fee_settings. */
    public static function fraisHorsHonoraires(string $sep = "\u{202F}"): array
    {
        $f = fn (string $cle) => self::fcfa((int) self::get($cle), $sep);
        $t = fn (string $cle) => self::nombre(self::get($cle));

        return [
            'Élaboration des états financiers' => $f('frais.etats_financiers_smt') . ' (système minimal de trésorerie) ou ' . $f('frais.etats_financiers_normal') . ' (système normal)',
            'Visa ou certification des comptes' => (string) self::get('frais.visa_certification'),
            "PV d'assemblée générale ordinaire (sociétés)" => $f('frais.pv_ago') . ' + ' . $f('frais.pv_ago_formalites') . ' de formalités',
            "Convention de compte courant d'associé" => $t('frais.convention_compte_courant_taux') . "\u{00A0}% du montant + " . $f('frais.convention_compte_courant_formalites') . ' de formalités',
            'Registre des bénéficiaires effectifs' => 'Environ ' . $f('frais.registre_beneficiaires'),
        ];
    }

    /** Nombre avec séparateur de milliers (espace fine insécable par défaut). */
    public static function montant(int $n, string $sep = "\u{202F}"): string
    {
        return number_format($n, 0, ',', $sep);
    }

    public static function fcfa(int $n, string $sep = "\u{202F}"): string
    {
        return self::montant($n, $sep) . "\u{00A0}F\u{00A0}CFA";
    }

    /** Taux lisible : 1 → « 1 », 1.5 → « 1,5 ». */
    public static function nombre(int|float|string $v): string
    {
        return str_replace('.', ',', (string) (0 + $v));
    }

    /** Charge publique de GET /api/tarifs : aucun renseignement personnel. */
    public static function exportPublic(): array
    {
        $tous = self::tous();

        return [
            'source' => 'DC-KNOWING, table fee_settings',
            'devise' => 'XOF',
            'mis_a_jour' => $tous->pluck('mis_a_jour')->filter()->max(),
            'parametres' => $tous->map(fn ($l) => [
                'cle' => $l['cle'],
                'valeur' => $l['valeur'],
                'type' => $l['type'],
                'libelle' => $l['libelle'],
                'groupe' => $l['groupe'],
                'unite' => $l['unite'],
                'note' => $l['note'],
            ])->values()->all(),
            'cga' => [
                'parametres' => self::parametresCga(),
                'regles' => [
                    'total_entree' => 'droit_adhesion + socle_mensuel × mois_avance',
                    'cotisation_annuelle' => 'cotisation_forfait si CA ≤ cotisation_seuil_ca, sinon CA × cotisation_taux ÷ 100 (arrondi au franc)',
                    'cotisation_mensuelle' => 'cotisation_annuelle ÷ 12 (arrondi au franc)',
                    'eligibilite' => 'CA ≤ plafond_eligibilite_ca ; au-delà, offres du cabinet',
                ],
            ],
            'frais_hors_honoraires' => self::fraisHorsHonoraires(' '),
        ];
    }
}
