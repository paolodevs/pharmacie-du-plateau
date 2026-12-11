<?php

namespace App\Models;

use Database\Factories\PublicationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Publication extends Model
{
    /** @use HasFactory<PublicationFactory> */
    use HasFactory;

    protected $fillable = ['titre', 'resume', 'contenu'];

    protected function casts(): array
    {
        return [
            'publie_le' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $publication): void {
            $base = Str::slug($publication->titre) ?: 'publication';
            $slug = $base;
            $suffixe = 2;

            while (static::query()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffixe;
                $suffixe++;
            }

            $publication->slug = $slug;
        });
    }

    public function scopePubliees(Builder $query): Builder
    {
        return $query->where('statut', 'publie')
            ->where('publie_le', '<=', now());
    }

    public function publier(): void
    {
        $this->forceFill([
            'statut' => 'publie',
            'publie_le' => $this->publie_le ?? now(),
        ])->save();
    }

    public function retirer(): void
    {
        $this->forceFill(['statut' => 'retire'])->save();
    }

    public function remettreEnBrouillon(): void
    {
        $this->forceFill(['statut' => 'brouillon'])->save();
    }

    public function creePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par_id');
    }

    public function modifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par_id');
    }
}
