<?php

namespace App\View\Composers;

use App\Models\Garde;
use App\Models\Horaire;
use Illuminate\View\View;

class HorairesComposer
{
    public function compose(View $view): void
    {
        $garde = Garde::query()
            ->whereDate('fin', '>=', today())
            ->orderBy('debut')
            ->first();

        $view->with([
            'horairesResume' => Horaire::resume(),
            'prochaineGarde' => $garde ? [
                'debut' => $garde->debut,
                'fin' => $garde->fin,
                'enCours' => $garde->debut->lte(today()),
            ] : null,
        ]);
    }
}
