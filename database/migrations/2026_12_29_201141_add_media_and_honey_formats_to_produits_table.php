<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->string('media_path')->nullable();
            $table->string('media_type', 10)->nullable();
        });

        Schema::create('produit_formats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produit_id')->constrained('produits')->cascadeOnDelete();
            $table->string('format', 160)->nullable();
            $table->unsignedInteger('prix_fcfa')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });

        DB::table('produits')
            ->where('categorie', 'miel')
            ->where(function ($query): void {
                $query->whereNotNull('format')->orWhereNotNull('prix_fcfa');
            })
            ->orderBy('id')
            ->chunkById(100, function ($produits): void {
                foreach ($produits as $produit) {
                    DB::table('produit_formats')->insert([
                        'produit_id' => $produit->id,
                        'format' => $produit->format,
                        'prix_fcfa' => $produit->prix_fcfa,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('produit_formats') && DB::table('produit_formats')->exists()) {
            throw new RuntimeException('Rollback refusé : produit_formats contient des formats, prix ou références d’image qui seraient supprimés.');
        }

        if (Schema::hasTable('produits')
            && Schema::hasColumn('produits', 'media_path')
            && Schema::hasColumn('produits', 'media_type')
            && DB::table('produits')->where(function ($query): void {
                $query->whereNotNull('media_path')->orWhereNotNull('media_type');
            })->exists()) {
            throw new RuntimeException('Rollback refusé : produits contient des références aux médias qui seraient supprimées.');
        }

        if (Schema::hasTable('commandes_miel')) {
            throw new RuntimeException('Rollback refusé : commandes_miel dépend de produit_formats. Restaurez une sauvegarde cohérente ou gérez d’abord les migrations dépendantes.');
        }

        Schema::dropIfExists('produit_formats');

        Schema::table('produits', function (Blueprint $table) {
            $table->dropColumn(['media_path', 'media_type']);
        });
    }
};
