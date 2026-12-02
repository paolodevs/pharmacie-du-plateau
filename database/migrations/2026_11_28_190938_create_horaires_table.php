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
       Schema::create('horaires', function (Blueprint $table) {
    $table->id();
    $table->unsignedTinyInteger('jour')->unique(); // 1 = lundi ... 7 = dimanche
    $table->boolean('ouvert')->default(true);
    $table->time('ouverture')->nullable();
    $table->time('fermeture')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horaires');
    }
};
