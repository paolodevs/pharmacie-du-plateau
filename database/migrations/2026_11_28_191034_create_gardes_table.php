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
       Schema::create('gardes', function (Blueprint $table) {
    $table->id();
    $table->date('debut');
    $table->date('fin');
    $table->string('note')->nullable();
    $table->timestamps();
    $table->index(['debut', 'fin']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gardes');
    }
};
