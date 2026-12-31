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
        // This audit trail must remain when a client later removes the demand.
        Schema::create('demande_transferts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('demande_id');
            $table->unsignedBigInteger('ancien_responsable_user_id')->nullable();
            $table->string('ancien_responsable_nom', 160);
            $table->unsignedBigInteger('nouveau_responsable_user_id');
            $table->string('nouveau_responsable_nom', 160);
            $table->unsignedBigInteger('acteur_user_id');
            $table->string('acteur_nom', 160);
            $table->text('motif')->nullable();
            $table->timestamps();

            $table->index(['demande_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('demande_transferts');
    }
};
