<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Demandes des clients : ordonnance (fichier facultatif) ou disponibilité d'un produit.
     * Le fichier d'ordonnance est rangé dans un dossier PRIVÉ (hors de public/) et supprimé dès le traitement.
     */
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20); // ordonnance | disponibilite
            $table->text('message')->nullable();
            $table->string('ordonnance_chemin')->nullable();
            $table->string('ordonnance_mime', 60)->nullable();
            $table->dateTime('ordonnance_supprimee_le')->nullable();
            $table->string('statut', 20)->default('nouvelle'); // nouvelle | en_cours | traitee
            $table->foreignId('prise_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('prise_le')->nullable();
            $table->text('reponse')->nullable();
            $table->dateTime('traitee_le')->nullable();
            $table->timestamps();

            $table->index(['statut', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
