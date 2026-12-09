<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Le poste n'est qu'une étiquette ; ce sont les « permissions » cochées qui donnent les accès (employés seulement).
            $table->foreignId('poste_id')->nullable()->after('role')->constrained('postes')->nullOnDelete();
            $table->json('permissions')->nullable()->after('poste_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('poste_id');
            $table->dropColumn('permissions');
        });
    }
};
