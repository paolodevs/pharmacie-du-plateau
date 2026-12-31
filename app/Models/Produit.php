<?php

namespace App\Models;

use Database\Factories\ProduitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produit extends Model
{
    /** @use HasFactory<ProduitFactory> */
    use HasFactory;

    protected $fillable = ['nom', 'description', 'format', 'prix_fcfa', 'visible', 'position'];

    protected function casts(): array
    {
        return [
            'prix_fcfa' => 'integer',
            'visible' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function scopeVisibles(Builder $query): Builder
    {
        return $query->where('visible', true);
    }

    public function formats(): HasMany
    {
        return $this->hasMany(ProduitFormat::class)->orderBy('id');
    }
}
