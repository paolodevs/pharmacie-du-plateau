<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('commande_miel_historiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_miel_id')->constrained('commandes_miel')->cascadeOnDelete();
            $table->string('ancien_statut', 20)->nullable();
            $table->string('nouveau_statut', 20);
            $table->foreignId('acteur_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('acteur_archive_id')->nullable()->constrained('comptes_archives')->nullOnDelete();
            $table->timestamps();

            $table->index(['commande_miel_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commande_miel_historiques');
    }
};
