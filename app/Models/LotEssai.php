<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LotEssai extends Model
{
    protected $table = 'essai_lots';

    protected $fillable = ['id', 'empreinte_base', 'etat', 'cree_le', 'nettoye_le'];

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'cree_le' => 'datetime',
            'nettoye_le' => 'datetime',
        ];
    }

    public function traces(): HasMany
    {
        return $this->hasMany(TraceEssai::class, 'lot_id');
    }
}
