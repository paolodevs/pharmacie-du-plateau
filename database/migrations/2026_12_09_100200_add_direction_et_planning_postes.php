<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - postes.direction : poste de direction (pharmacienne titulaire, responsable du personnel…) :
     *   seuls ces postes peuvent se voir accorder la consultation des plannings d'autres postes.
     * - users.planning_postes : liste des postes dont la personne peut voir le planning (choisie par l'administratrice).
     */
    public function up(): void
    {
        Schema::table('postes', function (Blueprint $table) {
            $table->boolean('direction')->default(false)->after('nom');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('planning_postes')->nullable()->after('permissions');
        });

        DB::table('postes')->whereIn('nom', ['Pharmacienne titulaire', 'Responsable du personnel'])->update(['direction' => true]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('planning_postes'));
        Schema::table('postes', fn (Blueprint $table) => $table->dropColumn('direction'));
    }
};
