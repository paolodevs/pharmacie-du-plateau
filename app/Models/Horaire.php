<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horaire extends Model
{
    protected $fillable = ['jour', 'ouvert', 'ouverture', 'fermeture'];

    public static function resume(): string
    {
        $horaires = static::query()->orderBy('jour')->get()->keyBy('jour');

        if ($horaires->count() !== 7 || collect(range(1, 7))->diff($horaires->keys())->isNotEmpty()) {
            return 'Horaires à venir';
        }

        $jours = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
        $formaterHeure = static function (string $heure): string {
            [$heures, $minutes] = explode(':', substr($heure, 0, 5));
            $texte = (int) $heures.' h';

            return (int) $minutes === 0 ? $texte : $texte.' '.(int) $minutes;
        };
        $groupes = [];

        foreach ($jours as $numero => $jour) {
            $horaire = $horaires->get($numero);
            $texteHoraire = $horaire->ouvert && $horaire->ouverture && $horaire->fermeture
                ? $formaterHeure($horaire->ouverture).' – '.$formaterHeure($horaire->fermeture)
                : 'fermé';
            $dernierGroupe = count($groupes) - 1;

            if ($dernierGroupe >= 0 && $groupes[$dernierGroupe]['horaire'] === $texteHoraire) {
                $groupes[$dernierGroupe]['fin'] = $jour;

                continue;
            }

            $groupes[] = ['debut' => $jour, 'fin' => $jour, 'horaire' => $texteHoraire];
        }

        return collect($groupes)
            ->map(function (array $groupe): string {
                $periode = $groupe['debut'] === $groupe['fin']
                    ? $groupe['debut']
                    : $groupe['debut'].'–'.$groupe['fin'];

                return $periode.' : '.$groupe['horaire'];
            })
            ->implode(' · ');
    }
}
