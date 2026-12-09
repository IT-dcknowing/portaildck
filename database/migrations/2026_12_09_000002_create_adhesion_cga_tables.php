<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adhésion en ligne au CGA (document du 9 décembre 2026, §4.3).
 *
 * Lot 1 et ticket du lot 2 : demandes, tickets, pièces, journal, séquences.
 * Les colonnes des lots suivants (paiement, numéro d'adhérent, contrat,
 * intégration) sont prévues mais pas encore alimentées.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Compteurs annuels (tickets TCK-CGA-AAAA-NNNN, plus tard adhérents DCK-CGAAAAA-ANNN).
        Schema::create('sequences_annuelles', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 50);
            $table->unsignedSmallInteger('annee');
            $table->unsignedInteger('valeur')->default(0);
            $table->timestamps();
            $table->unique(['cle', 'annee']);
        });

        Schema::create('adhesion_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            // brouillon · ticket_emis · paye · contrat_genere · signe · integre · a_rappeler · abandonne · refuse
            $table->string('statut', 30)->default('brouillon')->index();
            $table->unsignedTinyInteger('etape')->default(1);

            // Étape 1 : entreprise
            $table->string('raison_sociale')->nullable();
            $table->string('sigle', 100)->nullable();
            $table->string('forme_juridique', 50)->nullable();
            $table->unsignedBigInteger('capital')->nullable();
            $table->string('rccm', 100)->nullable()->index();
            $table->string('ncc', 50)->nullable()->index();
            $table->string('siege_commune', 100)->nullable();
            $table->string('siege_section', 50)->nullable();
            $table->string('siege_parcelle', 50)->nullable();
            $table->string('telephone', 30)->nullable();
            $table->string('email')->nullable();

            // Étape 2 : activité et fiscalité
            $table->text('activites')->nullable();
            $table->string('code_activite', 50)->nullable();
            $table->date('date_debut_activite')->nullable();
            $table->unsignedBigInteger('chiffre_affaires')->nullable();
            $table->string('regime', 30)->nullable();
            $table->string('cdi', 150)->nullable();
            $table->string('exercice_comptable', 20)->nullable();

            // Étape 3 : signataire et social
            $table->string('signataire_nom')->nullable();
            $table->string('signataire_qualite', 100)->nullable();
            $table->string('signataire_telephone', 30)->nullable();
            $table->string('signataire_email')->nullable();
            $table->unsignedInteger('nb_salaries')->nullable();
            $table->string('cnps_immatricule', 20)->nullable();
            $table->string('cnps_numero', 50)->nullable();

            // Étape 5 : récapitulatif et acceptations (horodatées)
            $table->unsignedTinyInteger('mois_avance')->nullable();
            $table->json('montants')->nullable();
            $table->timestamp('accepte_contrat_at')->nullable();
            $table->timestamp('accepte_frais_at')->nullable();
            $table->timestamp('consentement_donnees_at')->nullable();
            $table->timestamp('soumis_at')->nullable();

            $table->boolean('doublon_signale')->default(false);
            $table->timestamp('reprise_envoyee_at')->nullable();
            $table->string('ip', 45)->nullable();

            // Lots suivants (paiement, contrat, intégration, back-office) : non alimentés pour l'instant.
            $table->string('numero_adherent', 40)->nullable()->unique();
            $table->timestamp('paye_at')->nullable();
            $table->timestamp('contrat_genere_at')->nullable();
            $table->timestamp('signe_at')->nullable();
            $table->timestamp('integre_at')->nullable();
            $table->unsignedBigInteger('collaborateur_id')->nullable();
            $table->json('arrangement')->nullable();
            $table->string('motif_refus')->nullable();

            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adhesion_request_id')->constrained('adhesion_requests')->cascadeOnDelete();
            $table->string('reference', 30)->unique();
            $table->unsignedSmallInteger('annee');
            $table->unsignedInteger('numero');
            // emis · paye · abandonne · annule
            $table->string('statut', 20)->default('emis')->index();

            $table->unsignedBigInteger('droit_adhesion');
            $table->unsignedBigInteger('socle_mensuel');
            $table->unsignedTinyInteger('mois_avance');
            $table->unsignedBigInteger('socle_avance');
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('cotisation_annuelle');
            $table->unsignedBigInteger('cotisation_mensuelle');
            $table->json('detail')->nullable(); // instantané des paramètres et frais hors honoraires

            $table->timestamp('emis_at');
            $table->timestamp('expire_at')->index();
            $table->timestamp('relance_1_at')->nullable();
            $table->timestamp('relance_2_at')->nullable();
            $table->timestamp('abandonne_at')->nullable();

            // Lots 2 (paiement hors ligne) et 5 (paiement en ligne) : non alimentés pour l'instant.
            $table->timestamp('paye_at')->nullable();
            $table->unsignedBigInteger('montant_paye')->nullable();
            $table->string('moyen_paiement', 30)->nullable();
            $table->string('reference_paiement', 100)->nullable();

            $table->timestamps();
            $table->unique(['annee', 'numero']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adhesion_request_id')->constrained('adhesion_requests')->cascadeOnDelete();
            // rccm · statuts · piece_identite · dfe · liasse
            $table->string('type', 30);
            $table->string('nom_original');
            $table->string('disk', 30)->default('local');
            $table->string('chemin');
            $table->string('mime', 100);
            $table->unsignedBigInteger('taille');
            $table->string('sha256', 64)->nullable();
            $table->timestamps();
            $table->index(['adhesion_request_id', 'type']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('auditable');
            $table->string('action', 60);
            // demandeur · systeme · utilisateur (back-office, lots suivants)
            $table->string('acteur', 30)->default('systeme');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('adhesion_requests');
        Schema::dropIfExists('sequences_annuelles');
    }
};
