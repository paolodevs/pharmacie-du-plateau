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
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->string('categorie', 20);
            $table->string('nom', 160);
            $table->string('description', 500)->nullable();
            $table->string('format', 160)->nullable();
            $table->unsignedInteger('prix_fcfa')->nullable();
            $table->boolean('visible')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['categorie', 'visible', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produits');
    }
};
