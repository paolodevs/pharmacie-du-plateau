<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProduitFormat extends Model
{
    protected $fillable = ['format', 'prix_fcfa'];

    protected function casts(): array
    {
        return [
            'prix_fcfa' => 'integer',
        ];
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class);
    }
}
