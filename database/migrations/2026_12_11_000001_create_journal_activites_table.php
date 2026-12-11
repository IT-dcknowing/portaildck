<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal des activités du portail (back-office) : opérations des
 * administrateurs, enregistrements des formulaires, erreurs techniques.
 * Table en ajout seul : aucune modification ni suppression depuis l'application.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_activites', function (Blueprint $table) {
            $table->id();
            $table->string('categorie', 20)->index();      // admin · formulaire · technique
            $table->string('action', 80)->index();          // ex. connexion, article.publication
            $table->string('resultat', 20)->default('succes')->index(); // succes · echec · erreur
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('acteur', 190)->nullable();      // nom ou e-mail de l'administrateur au moment de l'action
            $table->string('cible_type', 60)->nullable();
            $table->string('cible_id', 60)->nullable();
            $table->string('cible_libelle', 255)->nullable();
            $table->text('message')->nullable();
            $table->json('details')->nullable();            // jamais de donnée personnelle de formulaire
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_activites');
    }
};
