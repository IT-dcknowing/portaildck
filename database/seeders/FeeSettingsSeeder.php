<?php

namespace Database\Seeders;

use App\Support\Tarifs;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Paramètres de prix du document « Mise à jour du portail » du 9 décembre 2026.
 *
 * Idempotent : une clé déjà présente garde sa valeur (elle a pu être modifiée
 * en back-office) ; seuls le libellé, le groupe, l'unité et la note sont remis
 * à jour. Une clé absente est créée avec la valeur ci-dessous.
 */
class FeeSettingsSeeder extends Seeder
{
    /** [clé, valeur, type, libellé, groupe, unité, note] */
    public const PARAMETRES = [
        // Adhésion au CGA
        ['cga.droit_adhesion', '25000', 'montant', "Droit d'adhésion au CGA", 'cga', 'F CFA', 'Payé une seule fois, à l’entrée.'],
        ['cga.cotisation_forfait', '60000', 'montant', 'Cotisation CGA forfaitaire', 'cga', 'F CFA / an', "Jusqu'au seuil de chiffre d'affaires ci-dessous."],
        ['cga.cotisation_seuil_ca', '6000000', 'montant', "Seuil de chiffre d'affaires de la cotisation forfaitaire", 'cga', 'F CFA', 'Cotisation forfaitaire si le CA est inférieur ou égal à ce seuil.'],
        ['cga.cotisation_taux', '1', 'taux', "Cotisation CGA au-delà du seuil", 'cga', "% du chiffre d'affaires", 'Par an, facturée chaque mois (÷ 12).'],
        ['cga.plafond_eligibilite_ca', '200000000', 'montant', "Plafond de chiffre d'affaires pour adhérer au CGA", 'cga', 'F CFA', 'Au-delà : offres du cabinet.'],
        ['cga.ticket_validite_jours', '15', 'entier', 'Validité du ticket', 'cga', 'jours', null],
        ['cga.relance_1_jours', '3', 'entier', 'Première relance du ticket non payé', 'cga', 'jours après émission', null],
        ['cga.relance_2_jours', '7', 'entier', 'Deuxième relance du ticket non payé', 'cga', 'jours après émission', null],

        // Socle des applications
        ['socle.mensuel', '10000', 'montant', 'Socle des applications', 'socle', 'F CFA / mois', 'Sell Flow, Compta Flow, RH Flow.'],
        ['socle.mois_avance', '6', 'entier', "Mois de socle payés d'avance à l'entrée", 'socle', 'mois', null],

        // Frais hors honoraires (additif, pour information)
        ['frais.etats_financiers_smt', '110000', 'montant', 'Élaboration des états financiers (système minimal de trésorerie)', 'frais_hors_honoraires', 'F CFA', null],
        ['frais.etats_financiers_normal', '200000', 'montant', 'Élaboration des états financiers (système normal)', 'frais_hors_honoraires', 'F CFA', null],
        ['frais.visa_certification', "Selon le barème de l'Ordre des Experts-Comptables", 'texte', 'Visa ou certification des comptes', 'frais_hors_honoraires', null, null],
        ['frais.pv_ago', '50000', 'montant', "PV d'assemblée générale ordinaire (sociétés)", 'frais_hors_honoraires', 'F CFA', null],
        ['frais.pv_ago_formalites', '30000', 'montant', "Formalités du PV d'assemblée générale ordinaire", 'frais_hors_honoraires', 'F CFA', null],
        ['frais.convention_compte_courant_taux', '1', 'taux', "Convention de compte courant d'associé", 'frais_hors_honoraires', '% du montant', null],
        ['frais.convention_compte_courant_formalites', '50000', 'montant', "Formalités de la convention de compte courant d'associé", 'frais_hors_honoraires', 'F CFA', null],
        ['frais.registre_beneficiaires', '70000', 'montant', 'Registre des bénéficiaires effectifs', 'frais_hors_honoraires', 'F CFA (environ)', 'Montant indicatif.'],

        // Établissements
        ['etablissement.supplement_non_centralise', '30', 'taux', 'Supplément par établissement non centralisé', 'etablissements', '% des honoraires du siège', 'Plus les déplacements si des travaux se font sur place.'],
    ];

    public function run(): void
    {
        $now = now();
        foreach (self::PARAMETRES as $i => [$cle, $valeur, $type, $libelle, $groupe, $unite, $note]) {
            $meta = ['type' => $type, 'libelle' => $libelle, 'groupe' => $groupe, 'unite' => $unite, 'note' => $note, 'ordre' => $i + 1, 'updated_at' => $now];

            if (DB::table('fee_settings')->where('cle', $cle)->exists()) {
                DB::table('fee_settings')->where('cle', $cle)->update($meta);
            } else {
                DB::table('fee_settings')->insert(['cle' => $cle, 'valeur' => $valeur, 'created_at' => $now] + $meta);
            }
        }

        if (class_exists(Tarifs::class)) {
            Tarifs::oublier();
        }
    }
}
