<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Publications du back-office : articles (/ressources/{slug}) et actualités
 * du cabinet (/actualites/{slug}), rédigées en HTML.
 *
 * Visible publiquement si statut = 'publie' ET publie_le <= maintenant
 * (statut 'publie' avec une date future = publication programmée).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);                       // article · actualite
            $table->string('titre', 255);
            $table->string('slug', 190);
            $table->string('titre_seo', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('axe', 60)->nullable();            // thématique des articles (config/ressources.php)
            $table->longText('html')->nullable();             // code HTML tel que saisi
            $table->longText('html_assaini')->nullable();     // version assainie utilisée pour l'affichage
            $table->longText('css')->nullable();              // CSS complémentaire tel que saisi
            $table->longText('css_assaini')->nullable();      // CSS assaini et isolé (.dk-pub-{id})
            $table->foreignId('image_id')->nullable()->constrained('medias')->nullOnDelete();
            $table->string('image_alt', 500)->nullable();
            $table->foreignId('image_sociale_id')->nullable()->constrained('medias')->nullOnDelete();
            $table->string('statut', 20)->default('brouillon'); // brouillon · publie · archive
            $table->timestamp('publie_le')->nullable();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['type', 'slug']);
            $table->index(['type', 'statut', 'publie_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
