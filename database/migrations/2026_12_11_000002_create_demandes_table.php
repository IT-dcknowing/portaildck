<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demandes reçues par les formulaires publics (back-office, module « Demandes »).
 *
 * Chaque soumission est conservée telle qu'envoyée : réponses complètes (JSON),
 * instantané des libellés des champs, page d'envoi et provenance marketing.
 * Les colonnes nom, entreprise, email, telephone sont extraites pour la liste.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();          // DEM-2026-00001
            $table->string('type', 40)->index();                // creation, devis, contact, cga…
            $table->string('type_libelle', 150)->nullable();    // libellé au moment de l'envoi
            $table->string('offre_cle', 150)->nullable()->index();
            $table->string('offre_libelle', 255)->nullable();

            // Colonnes extraites pour la liste et la recherche
            $table->string('nom')->nullable();
            $table->string('entreprise')->nullable();
            $table->string('email')->nullable();
            $table->string('telephone', 60)->nullable();

            // Contenu original, intégral
            $table->json('payload');
            $table->json('libelles')->nullable();

            // Contexte de l'envoi
            $table->text('page_envoi')->nullable();
            $table->text('url_action')->nullable();
            $table->text('referer')->nullable();
            $table->text('user_agent')->nullable();

            // Provenance marketing (mémorisée en session à l'arrivée sur le site)
            $table->string('utm_source')->nullable()->index();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('utm_term')->nullable();
            $table->string('utm_content')->nullable();
            $table->string('gclid')->nullable();
            $table->string('fbclid')->nullable();
            $table->text('page_arrivee')->nullable();
            $table->timestamp('provenance_le')->nullable();

            // Enregistrement d'origine (table historique) s'il existe
            $table->string('origine_table', 64)->nullable();
            $table->string('origine_id', 64)->nullable();
            $table->string('source', 20)->default('formulaire')->index(); // formulaire · import

            // Consultation dans l'administration
            $table->timestamp('lu_le')->nullable()->index();
            $table->unsignedBigInteger('lu_par')->nullable();

            $table->timestamps();
            $table->index('created_at');
            $table->unique(['origine_table', 'origine_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
