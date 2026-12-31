<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandeTransfert extends Model
{
    protected $fillable = [
        'demande_id',
        'ancien_responsable_user_id',
        'ancien_responsable_nom',
        'nouveau_responsable_user_id',
        'nouveau_responsable_nom',
        'acteur_user_id',
        'acteur_nom',
        'motif',
    ];

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }
}
