<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Renseigné quand le client supprime son compte : la ligne reste (verrouillée), l'identité est archivée à part.
            $table->timestamp('supprime_le')->nullable()->after('derniere_connexion');
            // Preuve que la personne a accepté la confidentialité et les conditions à l'inscription.
            $table->timestamp('conditions_acceptees_le')->nullable()->after('supprime_le');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['supprime_le', 'conditions_acceptees_le']);
        });
    }
};
