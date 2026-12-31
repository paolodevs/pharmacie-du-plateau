<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommandeMielHistorique extends Model
{
    protected $fillable = [
        'ancien_statut',
        'nouveau_statut',
        'acteur_user_id',
        'acteur_archive_id',
    ];

    public function commande(): BelongsTo
    {
        return $this->belongsTo(CommandeMiel::class, 'commande_miel_id');
    }

    public function acteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acteur_user_id');
    }

    public function acteurArchive(): BelongsTo
    {
        return $this->belongsTo(ComptesArchive::class, 'acteur_archive_id');
    }
}
