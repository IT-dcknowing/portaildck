<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des publications : un instantané complet à chaque enregistrement
 * qui modifie le contenu. Permet de consulter et restaurer une version.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publication_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->cascadeOnDelete();
            $table->unsignedInteger('numero');
            $table->string('motif', 40)->default('modification'); // creation · modification · restauration
            $table->string('titre', 255);
            $table->json('donnees');                              // instantané complet des champs de contenu
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('auteur', 190)->nullable();            // nom de l'administrateur au moment de l'enregistrement
            $table->timestamp('created_at')->nullable();

            $table->unique(['publication_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_versions');
    }
};
