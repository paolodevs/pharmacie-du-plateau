<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_actions', function (Blueprint $table) {
            // Nom et e-mail de l'auteur au moment de l'action : le journal reste lisible même si son compte est supprimé.
            $table->string('auteur')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('journal_actions', function (Blueprint $table) {
            $table->dropColumn('auteur');
        });
    }
};
