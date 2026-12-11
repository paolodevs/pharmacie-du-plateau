<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TachePlanning extends Model
{
    protected $table = 'taches_planning';

    /** L'état « terminée / vérifiée » ne se change que par le code, jamais par un formulaire. */
    protected $fillable = ['user_id', 'date', 'titre'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'terminee_le' => 'datetime',
            'verifiee_le' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifieePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifiee_par_id');
    }

    public function estTerminee(): bool
    {
        return $this->terminee_le !== null;
    }

    public function estVerifiee(): bool
    {
        return $this->verifiee_le !== null;
    }

    /** Lundi de la semaine demandée (date quelconque de cette semaine, « AAAA-MM-JJ ») ; si la valeur est invalide : la semaine en cours. */
    public static function lundiDe(mixed $date): Carbon
    {
        $jour = today();

        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            try {
                $essai = Carbon::createFromFormat('!Y-m-d', $date);
                if ($essai && $essai->format('Y-m-d') === $date) {
                    $jour = $essai;
                }
            } catch (\Throwable) {
                // valeur impossible : on garde la semaine en cours
            }
        }

        return $jour->copy()->startOfWeek(CarbonInterface::MONDAY);
    }
}
