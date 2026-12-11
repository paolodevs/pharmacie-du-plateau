<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TraceEssai extends Model
{
    protected $table = 'essai_traces';

    protected $fillable = [
        'lot_id',
        'table_cible',
        'identifiant_cible',
        'operation',
        'instantane',
        'fichiers',
        'metadonnees',
        'cree_le',
        'mis_a_jour_le',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'instantane' => 'array',
            'fichiers' => 'array',
            'metadonnees' => 'array',
            'cree_le' => 'datetime',
            'mis_a_jour_le' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LotEssai::class, 'lot_id');
    }
}
