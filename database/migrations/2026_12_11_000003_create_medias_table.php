<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bibliothèque de médias du back-office : images importées, ré-encodées en WebP
 * et servies depuis public/medias/ (voir config/publications.php).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medias', function (Blueprint $table) {
            $table->id();
            $table->string('fichier', 255)->unique();       // chemin relatif au dossier des médias (ex. 2026/12/photo-a1b2c3.webp)
            $table->string('url', 255);                       // chemin public (ex. /medias/2026/12/photo-a1b2c3.webp)
            $table->string('nom_origine', 255);
            $table->string('mime', 60);
            $table->unsignedBigInteger('poids');              // octets, après optimisation
            $table->unsignedInteger('largeur');
            $table->unsignedInteger('hauteur');
            $table->string('alt', 500)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medias');
    }
};
