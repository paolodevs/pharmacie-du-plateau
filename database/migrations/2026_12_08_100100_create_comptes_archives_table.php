<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identité conservée à l'écart quand un client supprime son compte (traçabilité de la pharmacie).
     * Après "conserver_jusqu_au", la commande « php artisan comptes:anonymiser » efface nom et e-mail.
     */
    public function up(): void
    {
        Schema::create('comptes_archives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('nom')->nullable();
            $table->string('email')->nullable();
            $table->string('role', 20)->default('client');
            $table->timestamp('inscrit_le')->nullable();
            $table->dateTime('supprime_le');
            $table->dateTime('conserver_jusqu_au')->index();
            $table->timestamp('anonymise_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comptes_archives');
    }
};
