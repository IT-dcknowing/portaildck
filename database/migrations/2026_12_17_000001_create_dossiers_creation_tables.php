<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parcours « Création d'entreprise » : dossier, pièces, paiements,
 * documents finaux et historique. Conseiller = compte administrateur
 * (users.whatsapp et users.photo ajoutés pour l'affichage côté client).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'whatsapp')) {
                $t->string('whatsapp', 30)->nullable();
            }
            if (! Schema::hasColumn('users', 'photo')) {
                $t->string('photo')->nullable();
            }
        });

        Schema::create('dossiers_creation', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();          // CRE-AAAA-NNNNN
            $t->string('source', 20)->default('formulaire'); // formulaire · devis
            $t->string('devis_reference', 50)->nullable();   // DEV-… si la demande vient de « Mes devis »
            $t->unsignedBigInteger('demande_id')->nullable()->index();
            $t->string('forme', 20)->index();
            $t->string('denomination')->nullable();
            $t->string('client_nom');
            $t->string('client_email')->index();
            $t->string('client_telephone', 30)->nullable();
            $t->json('formulaire')->nullable();              // réponses du formulaire d'origine
            $t->json('infos')->nullable();                   // 4 questions de l'espace de suivi
            $t->unsignedBigInteger('conseiller_id')->nullable()->index();
            $t->string('statut', 40)->default('nouvelle')->index();
            // Devis publié par le conseiller.
            $t->unsignedBigInteger('devis_montant')->nullable();
            $t->unsignedBigInteger('acompte_montant')->nullable();
            $t->text('devis_detail')->nullable();
            $t->timestamp('devis_envoye_le')->nullable();
            $t->timestamp('devis_accepte_le')->nullable();
            $t->string('paiement_mode', 20)->nullable();     // cabinet · wave · orange_money
            $t->string('cepici_numero', 60)->nullable();
            $t->timestamp('immatricule_le')->nullable();     // pour la relance du casier judiciaire
            // Accès à l'espace de suivi (code à 6 chiffres envoyé par e-mail).
            $t->string('code_hash')->nullable();
            $t->timestamp('code_expire_le')->nullable();
            $t->unsignedTinyInteger('code_tentatives')->default(0);
            $t->timestamp('derniere_relance_le')->nullable();
            $t->unsignedTinyInteger('nb_relances')->default(0);
            $t->timestamp('alerte_conseiller_le')->nullable();
            $t->timestamp('relance_casier_le')->nullable();
            $t->timestamps();
        });

        Schema::create('dossier_pieces', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dossier_id')->constrained('dossiers_creation')->cascadeOnDelete();
            $t->string('cle', 60);
            $t->string('libelle', 500);
            $t->string('par', 10)->default('client');        // client · cabinet
            $t->string('condition', 255)->nullable();        // « si … » : peut être non concernée
            $t->unsignedSmallInteger('ordre')->default(0);
            $t->string('statut', 20)->default('manquante');  // manquante · recue · validee · a_refaire · non_concernee
            $t->text('commentaire')->nullable();             // commentaire du conseiller (À refaire)
            $t->json('fichiers')->nullable();                // [{chemin, nom, taille, mime, depose_le}]
            $t->timestamp('recue_le')->nullable();
            $t->timestamp('validee_le')->nullable();
            $t->timestamps();
            $t->unique(['dossier_id', 'cle']);
        });

        Schema::create('dossier_paiements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dossier_id')->constrained('dossiers_creation')->cascadeOnDelete();
            $t->string('mode', 20);                          // cabinet · wave · orange_money
            $t->unsignedBigInteger('montant')->nullable();
            $t->string('transaction_id', 100)->nullable();
            $t->string('preuve_chemin')->nullable();
            $t->string('preuve_nom')->nullable();
            $t->string('statut', 20)->default('en_verification'); // prevu · en_verification · valide · refuse
            $t->text('motif_refus')->nullable();
            $t->unsignedBigInteger('traite_par')->nullable();
            $t->timestamp('traite_le')->nullable();
            $t->timestamps();
        });

        Schema::create('dossier_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dossier_id')->constrained('dossiers_creation')->cascadeOnDelete();
            $t->string('type', 20);                          // rccm · idu · dfe · statuts · autre
            $t->string('libelle')->nullable();
            $t->string('chemin');
            $t->string('nom');
            $t->unsignedBigInteger('depose_par')->nullable();
            $t->timestamps();
        });

        Schema::create('dossier_evenements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dossier_id')->constrained('dossiers_creation')->cascadeOnDelete();
            $t->string('type', 40);                          // statut · piece · paiement · message · relance · code …
            $t->string('acteur', 20)->default('systeme');    // client · conseiller · systeme
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('statut_avant', 40)->nullable();
            $t->string('statut_apres', 40)->nullable();
            $t->text('message')->nullable();
            $t->json('details')->nullable();
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dossier_evenements');
        Schema::dropIfExists('dossier_documents');
        Schema::dropIfExists('dossier_paiements');
        Schema::dropIfExists('dossier_pieces');
        Schema::dropIfExists('dossiers_creation');
    }
};
