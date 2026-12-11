<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('essai_lots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('empreinte_base', 64);
            $table->string('etat', 20)->default('actif');
            $table->dateTime('cree_le');
            $table->dateTime('nettoye_le')->nullable();
            $table->index(['etat', 'empreinte_base']);
        });

        Schema::create('essai_traces', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('lot_id')->constrained('essai_lots')->cascadeOnDelete();
            $table->string('table_cible', 64);
            $table->string('identifiant_cible', 64);
            $table->string('operation', 20);
            $table->json('instantane')->nullable();
            $table->json('fichiers')->nullable();
            $table->json('metadonnees')->nullable();
            $table->dateTime('cree_le');
            $table->dateTime('mis_a_jour_le')->nullable();
            $table->unique(['lot_id', 'table_cible', 'identifiant_cible'], 'essai_traces_lot_cible_unique');
            $table->index(['lot_id', 'table_cible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('essai_traces');
        Schema::dropIfExists('essai_lots');
    }
};
