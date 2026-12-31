<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStatutCommandeMielRequest;
use App\Models\CommandeMiel;
use App\Models\JournalAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminCommandesMielController extends Controller
{
    public function index(): View
    {
        $commandes = CommandeMiel::query()
            ->with([
                'client:id,name',
                'compteArchive:id,nom',
                'historiques.acteur:id,name',
                'historiques.acteurArchive:id,nom',
            ])
            ->latest()
            ->paginate(20);

        return view('pages.admin.commandes-miel', [
            'commandes' => $commandes,
            'enAttente' => CommandeMiel::where('statut', 'en_attente')->count(),
        ]);
    }

    public function updateStatus(UpdateStatutCommandeMielRequest $request, CommandeMiel $commande): RedirectResponse
    {
        $nouveauStatut = (string) $request->validated('statut');

        DB::transaction(function () use ($request, $commande, $nouveauStatut): void {
            $commande = CommandeMiel::query()->lockForUpdate()->findOrFail($commande->id);

            if (! $commande->peutPasserA($nouveauStatut)) {
                throw ValidationException::withMessages([
                    'statut' => 'Cette transition d’état n’est pas autorisée.',
                ]);
            }

            $ancienStatut = $commande->statut;
            $commande->forceFill(['statut' => $nouveauStatut])->save();
            $commande->historiques()->create([
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => $nouveauStatut,
                'acteur_user_id' => $request->user()->id,
            ]);

            JournalAction::enregistrer('commande_miel.statut_modifie', $commande, [
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => $nouveauStatut,
            ]);
        });

        return redirect()->route('admin-commandes-miel')->with('status', 'L’état de la commande a été mis à jour.');
    }
}
