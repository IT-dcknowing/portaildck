<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remet les tables des formulaires du portail en état de recevoir les demandes.
 *
 * - client_cga avait été créée sans aucune colonne métier : chaque adhésion CGA
 *   échouait à l'enregistrement.
 * - modifications_entreprise et radiations ne stockaient pas les coordonnées du
 *   demandeur.
 *
 * Chaque colonne n'est ajoutée que si elle manque : la migration peut tourner
 * sans risque sur une base de production déjà partiellement corrigée à la main.
 */
return new class extends Migration
{
    private const CGA_COLUMNS = [
        'nom' => 'string', 'email' => 'string', 'telephone' => 'string', 'ville' => 'string',
        'entreprise' => 'string', 'secteur' => 'string', 'statut' => 'string', 'effectif' => 'string',
        'services' => 'text', 'nom_commercial' => 'string', 'capital' => 'string', 'rccm' => 'string',
        'num_contribuable' => 'string', 'idu' => 'string', 'code_activite' => 'string',
        'centre_impots' => 'string', 'type_regime' => 'string', 'tva' => 'string', 'exercice' => 'string',
        'localisation_geo' => 'string', 'section' => 'string', 'parcelle' => 'string', 'siege' => 'string',
        'boite_postale' => 'string', 'chiffre_affaire' => 'string', 'debut_activite' => 'date',
        'activites' => 'text', 'representant_legal' => 'string', 'qualite_representant' => 'string',
        'cabinet_compta' => 'string', 'email_compta' => 'string', 'tel_compta' => 'string',
        'cnps' => 'string', 'cnps_num' => 'string', 'message' => 'text', 'attachment' => 'string',
        'newsletter' => 'boolean',
    ];

    private const MODIFICATION_COLUMNS = [
        'nom_demandeur' => 'string', 'email' => 'string', 'telephone' => 'string',
        'type_modification' => 'string', 'description' => 'text',
    ];

    private const RADIATION_COLUMNS = [
        'contact_name' => 'string', 'contact_phone' => 'string',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('client_cga')) {
            Schema::create('client_cga', function (Blueprint $table) {
                $table->id();
                $table->timestamps();
            });
        }

        $this->addMissing('client_cga', self::CGA_COLUMNS);
        $this->addMissing('modifications_entreprise', self::MODIFICATION_COLUMNS);
        $this->addMissing('radiations', self::RADIATION_COLUMNS);

        // La durée n'a pas de sens pour une modification : elle devient facultative.
        if (Schema::hasColumn('modifications_entreprise', 'duree_entreprise')) {
            Schema::table('modifications_entreprise', function (Blueprint $table) {
                $table->integer('duree_entreprise')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'modifications_entreprise' => self::MODIFICATION_COLUMNS,
            'radiations' => self::RADIATION_COLUMNS,
        ] as $table => $columns) {
            $existing = array_filter(array_keys($columns), fn ($c) => Schema::hasColumn($table, $c));
            if ($existing) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($existing));
            }
        }
        // client_cga n'est pas vidée : ses colonnes sont attendues par le modèle.
    }

    private function addMissing(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $missing = array_filter($columns, fn ($type, $name) => ! Schema::hasColumn($table, $name), ARRAY_FILTER_USE_BOTH);
        if (! $missing) {
            return;
        }

        Schema::table($table, function (Blueprint $t) use ($missing) {
            foreach ($missing as $name => $type) {
                $t->{$type}($name)->nullable();
            }
        });
    }
};
