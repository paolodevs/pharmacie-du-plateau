<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Identité d'un client dont le compte a été supprimé, gardée pour la traçabilité pendant une durée limitée. */
class ComptesArchive extends Model
{
    protected $table = 'comptes_archives';

    protected $fillable = ['user_id', 'nom', 'email', 'role', 'inscrit_le', 'supprime_le', 'conserver_jusqu_au', 'anonymise_le'];

    protected $casts = [
        'inscrit_le' => 'datetime',
        'supprime_le' => 'datetime',
        'conserver_jusqu_au' => 'datetime',
        'anonymise_le' => 'datetime',
    ];
}
