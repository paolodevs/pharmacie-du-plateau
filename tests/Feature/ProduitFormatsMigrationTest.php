<?php

namespace Tests\Feature;

use App\Models\CommandeMiel;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ProduitFormatsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rollback_refuses_to_remove_formats_and_order_snapshots(): void
    {
        Storage::fake('public');

        $produit = Produit::factory()->create([
            'categorie' => 'miel',
            'format' => 'Pot de 500 g',
            'prix_fcfa' => 0,
        ]);
        $produit->forceFill([
            'media_path' => 'produits/miel.webp',
            'media_type' => 'image',
        ])->save();
        $formatSansPrix = $produit->formats()->create(['format' => 'Pot de 250 g', 'prix_fcfa' => null]);
        $formatAvecPrixZero = $produit->formats()->create(['format' => 'Pot de 500 g', 'prix_fcfa' => 0]);
        $formatSansPrix->forceFill(['image_path' => 'formats-miel/250g.webp'])->save();

        Storage::disk('public')->put('produits/miel.webp', 'product image');
        Storage::disk('public')->put('formats-miel/250g.webp', 'format image');

        $commande = CommandeMiel::create([
            'produit_id' => $produit->id,
            'produit_format_id' => $formatAvecPrixZero->id,
            'produit_nom' => $produit->nom,
            'format_nom' => $formatAvecPrixZero->format,
            'quantite' => 1,
            'prix_unitaire_fcfa' => 0,
            'montant_total_fcfa' => 0,
            'statut' => 'en_attente',
        ]);

        $this->assertRollbackRefused('Rollback refusé : produit_formats contient des formats, prix ou références d’image qui seraient supprimés.');

        $this->assertDatabaseHas('produit_formats', [
            'id' => $formatSansPrix->id,
            'prix_fcfa' => null,
            'image_path' => 'formats-miel/250g.webp',
        ]);
        $this->assertDatabaseHas('produit_formats', [
            'id' => $formatAvecPrixZero->id,
            'prix_fcfa' => 0,
        ]);
        $this->assertDatabaseHas('commandes_miel', [
            'id' => $commande->id,
            'produit_format_id' => $formatAvecPrixZero->id,
            'format_nom' => 'Pot de 500 g',
            'prix_unitaire_fcfa' => 0,
        ]);
        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'media_path' => 'produits/miel.webp',
            'media_type' => 'image',
        ]);
        Storage::disk('public')->assertExists('produits/miel.webp');
        Storage::disk('public')->assertExists('formats-miel/250g.webp');
    }

    public function test_rollback_refuses_to_remove_product_media_references(): void
    {
        Storage::fake('public');

        $produit = Produit::factory()->create();
        $produit->forceFill([
            'media_path' => 'produits/medicament.webp',
            'media_type' => 'image',
        ])->save();
        Storage::disk('public')->put('produits/medicament.webp', 'product image');

        $this->assertRollbackRefused('Rollback refusé : produits contient des références aux médias qui seraient supprimées.');

        $this->assertDatabaseHas('produits', [
            'id' => $produit->id,
            'media_path' => 'produits/medicament.webp',
            'media_type' => 'image',
        ]);
        Storage::disk('public')->assertExists('produits/medicament.webp');
        $this->assertTrue(Schema::hasTable('produit_formats'));
    }

    public function test_rollback_refuses_while_the_order_table_depends_on_formats(): void
    {
        $this->assertRollbackRefused('Rollback refusé : commandes_miel dépend de produit_formats. Restaurez une sauvegarde cohérente ou gérez d’abord les migrations dépendantes.');

        $this->assertTrue(Schema::hasTable('produit_formats'));
        $this->assertTrue(Schema::hasColumn('produits', 'media_path'));
        $this->assertTrue(Schema::hasColumn('produits', 'media_type'));
    }

    public function test_rollback_removes_empty_schema_when_no_order_table_depends_on_it(): void
    {
        Schema::dropIfExists('commande_miel_historiques');
        Schema::dropIfExists('commandes_miel');

        $migration = require database_path('migrations/2026_12_29_201141_add_media_and_honey_formats_to_produits_table.php');
        $migration->down();

        $this->assertFalse(Schema::hasTable('produit_formats'));
        $this->assertFalse(Schema::hasColumn('produits', 'media_path'));
        $this->assertFalse(Schema::hasColumn('produits', 'media_type'));
    }

    private function assertRollbackRefused(string $expectedMessage): void
    {
        try {
            $migration = require database_path('migrations/2026_12_29_201141_add_media_and_honey_formats_to_produits_table.php');
            $migration->down();
        } catch (RuntimeException $exception) {
            $this->assertSame($expectedMessage, $exception->getMessage());

            return;
        }

        $this->fail('Expected the format migration rollback to be refused.');
    }
}
