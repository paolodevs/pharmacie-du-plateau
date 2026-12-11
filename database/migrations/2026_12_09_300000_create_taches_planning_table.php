<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Planning de la semaine : chaque membre du personnel ajoute ses tâches et les marque « terminées » ; l'administratrice vérifie. */
    public function up(): void
    {
        Schema::create('taches_planning', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->string('titre', 160);
            $table->dateTime('terminee_le')->nullable();
            $table->foreignId('verifiee_par_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verifiee_le')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches_planning');
    }
};
