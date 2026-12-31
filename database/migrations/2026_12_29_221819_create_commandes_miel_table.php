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
        Schema::create('commandes_miel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('compte_archive_id')->nullable()->constrained('comptes_archives')->nullOnDelete();
            $table->foreignId('produit_id')->nullable()->constrained('produits')->nullOnDelete();
            $table->foreignId('produit_format_id')->nullable()->constrained('produit_formats')->nullOnDelete();
            $table->string('produit_nom', 160);
            $table->string('format_nom', 160);
            $table->unsignedSmallInteger('quantite');
            $table->unsignedBigInteger('prix_unitaire_fcfa')->nullable();
            $table->unsignedBigInteger('montant_total_fcfa')->nullable();
            $table->string('statut', 20)->default('en_attente');
            $table->timestamps();

            $table->index(['statut', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commandes_miel');
    }
};
