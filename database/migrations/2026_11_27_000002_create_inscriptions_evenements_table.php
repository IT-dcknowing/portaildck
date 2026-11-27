<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Inscriptions aux événements du cabinet (Journées Portes Ouvertes, ateliers…). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inscriptions_evenements')) {
            return;
        }
        Schema::create('inscriptions_evenements', function (Blueprint $table) {
            $table->id();
            $table->string('evenement');          // slug de config/actualites.php
            $table->string('jour')->nullable();   // jour choisi (« 16 », « 17 »…)
            $table->string('nom');
            $table->string('email');
            $table->string('telephone');
            $table->string('entreprise')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
            $table->index('evenement');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscriptions_evenements');
    }
};
