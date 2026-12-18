<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suivi par e-mail des demandes de formalisation (cahier du 18/12/2026) :
 * dossier, e-mails échangés (envoyés et reçus, avec pièces jointes),
 * e-mails reçus impossibles à rattacher, progression de la relève IMAP et historique.
 * users.whatsapp et users.photo : page « Mon profil » du conseiller.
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
            $t->string('reference', 30)->unique();               // CRE-AAAA-NNNNN
            $t->string('prestation', 40)->default('formalisation')->index();
            $t->string('source', 20)->default('formulaire');      // formulaire · devis
            $t->string('devis_reference', 50)->nullable();        // DEV-… si la demande vient de « Mes devis »
            $t->unsignedBigInteger('demande_id')->nullable()->index();
            $t->string('forme', 20)->index();
            $t->string('denomination')->nullable();
            $t->string('client_nom');
            $t->string('client_email')->index();
            $t->string('client_telephone', 30)->nullable();
            $t->json('formulaire')->nullable();                   // réponses du formulaire d'origine
            $t->unsignedBigInteger('conseiller_id')->nullable()->index();
            $t->string('statut', 40)->default('nouvelle')->index();
            // E-mail de confirmation différé (envoyé par la commande planifiée).
            $t->timestamp('confirmation_prevue_le')->nullable()->index();
            $t->timestamp('confirmation_envoyee_le')->nullable();
            $t->unsignedTinyInteger('confirmation_tentatives')->default(0);
            $t->string('confirmation_erreur', 255)->nullable();
            $t->string('confirmation_verrou', 64)->nullable();
            $t->timestamp('confirmation_verrou_le')->nullable();
            $t->timestamp('confirmation_alerte_le')->nullable();  // cabinet prévenu de l'échec
            // Documents attendus que le cabinet a cochés comme reçus (clés de config('creation…')).
            $t->json('pieces_recues')->nullable();
            $t->timestamp('derniere_reponse_le')->nullable();
            $t->timestamp('attente_depuis_le')->nullable();       // début de l'attente d'une réponse
            $t->timestamp('alerte_sans_reponse_le')->nullable();
            $t->timestamps();
        });

        // E-mails échangés avec le prospect : envoyés (confirmation, pièces manquantes) et reçus.
        Schema::create('dossier_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dossier_id')->constrained('dossiers_creation')->cascadeOnDelete();
            $t->string('sens', 10);                               // sortant · entrant
            $t->string('type', 30);                               // confirmation · pieces_manquantes · reponse
            $t->string('canal', 20)->nullable();                  // smtp · imap · webhook · manuel
            $t->string('message_id', 255)->nullable()->unique();  // sans chevrons
            $t->string('in_reply_to', 255)->nullable();
            $t->text('references')->nullable();
            $t->string('de')->nullable();
            $t->string('de_nom')->nullable();
            $t->string('a')->nullable();
            $t->string('objet', 500)->nullable();
            $t->longText('texte')->nullable();                    // réponse sans la citation de l'ancien message
            $t->longText('texte_complet')->nullable();
            $t->json('pieces_jointes')->nullable();               // [{chemin, nom, taille, mime}]
            $t->json('pieces_ignorees')->nullable();              // [{nom, raison}]
            $t->json('details')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();        // conseiller (envoi manuel, rattachement)
            $t->timestamp('date_message')->nullable()->index();
            $t->timestamp('lu_le')->nullable();
            $t->timestamps();
        });

        // E-mails reçus qu'aucun dossier ne permet de rattacher (rattachement manuel dans l'administration).
        Schema::create('emails_non_rattaches', function (Blueprint $t) {
            $t->id();
            $t->string('canal', 20);                              // imap · webhook
            $t->string('motif', 40)->default('inconnu');          // inconnu · plusieurs_dossiers · non_remise
            $t->string('message_id', 255)->nullable()->unique();
            $t->string('in_reply_to', 255)->nullable();
            $t->text('references')->nullable();
            $t->string('de')->nullable();
            $t->string('de_nom')->nullable();
            $t->string('a')->nullable();
            $t->string('objet', 500)->nullable();
            $t->longText('texte')->nullable();
            $t->longText('texte_complet')->nullable();
            $t->json('pieces_jointes')->nullable();
            $t->json('pieces_ignorees')->nullable();
            $t->timestamp('date_message')->nullable();
            $t->foreignId('dossier_id')->nullable()->constrained('dossiers_creation')->nullOnDelete(); // rattaché ensuite
            $t->unsignedBigInteger('traite_par')->nullable();
            $t->timestamp('traite_le')->nullable()->index();      // rattaché ou écarté
            $t->timestamps();
        });

        // Progression de la relève IMAP (boîte partagée : aucun message n'est marqué ni déplacé sans raison).
        Schema::create('releves_imap', function (Blueprint $t) {
            $t->id();
            $t->string('compte', 191);                            // identifiant IMAP
            $t->string('dossier', 191);                           // ex. INBOX
            $t->unsignedBigInteger('uid_validite')->default(0);
            $t->unsignedBigInteger('dernier_uid')->default(0);    // dernier message examiné
            $t->unsignedBigInteger('uid_en_echec')->nullable();
            $t->unsignedTinyInteger('echecs')->default(0);
            $t->timestamp('derniere_releve_le')->nullable();
            $t->timestamps();
            $t->unique(['compte', 'dossier']);
        });

        Schema::create('dossier_evenements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dossier_id')->constrained('dossiers_creation')->cascadeOnDelete();
            $t->string('type', 40);                               // statut · email · reponse · conseiller · pieces · alerte
            $t->string('acteur', 20)->default('systeme');         // prospect · conseiller · systeme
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
        Schema::dropIfExists('releves_imap');
        Schema::dropIfExists('emails_non_rattaches');
        Schema::dropIfExists('dossier_messages');
        Schema::dropIfExists('dossiers_creation');
    }
};
