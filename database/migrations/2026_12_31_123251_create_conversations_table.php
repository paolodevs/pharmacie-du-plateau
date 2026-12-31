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
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('statut', 24)->default('envoyee');
            $table->foreignId('fermee_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('fermee_par_role', 20)->nullable();
            $table->dateTime('fermee_le')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'updated_at']);
            $table->index(['statut', 'updated_at']);
            $table->index(['responsable_id', 'statut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
