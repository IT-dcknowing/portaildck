<?php

use Database\Seeders\FeeSettingsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Source unique des prix (décisions du 9 décembre 2026) : lue par le site,
 * le portail et l'application JPO (GET /api/tarifs). Aucun montant en dur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_settings', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 100)->unique();
            $table->string('valeur', 500);
            // montant (F CFA, entier) · entier · taux (en %) · texte
            $table->string('type', 20)->default('montant');
            $table->string('libelle');
            $table->string('groupe', 50)->index();
            $table->string('unite', 50)->nullable();
            $table->text('note')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        // Valeurs du document du 9 décembre 2026 : présentes dès la migration,
        // sans lancer db:seed en production (voir docs/DEPLOIEMENT.md).
        (new FeeSettingsSeeder())->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_settings');
    }
};
