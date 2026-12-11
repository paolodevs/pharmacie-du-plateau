<?php

namespace App\Observers;

use App\Support\Essai\TraceurEssai;
use Illuminate\Database\Eloquent\Model;

class EssaiModeleObserver
{
    public function __construct(private TraceurEssai $traceur) {}

    public function creating(Model $model): void
    {
        $this->traceur->verifierCreation($model);
    }

    public function created(Model $model): void
    {
        $lot = $this->traceur->lotPour($model);

        if ($lot) {
            $this->traceur->enregistrerCreation($model, $lot);
        }
    }

    public function updating(Model $model): void
    {
        $lot = $this->traceur->lotPour($model);

        if ($lot) {
            $this->traceur->enregistrerModificationAvant($model, $lot);
        }
    }

    public function deleting(Model $model): void
    {
        $lot = $this->traceur->lotPour($model);

        if ($lot) {
            $this->traceur->enregistrerSuppressionAvant($model, $lot);
        }
    }
}
