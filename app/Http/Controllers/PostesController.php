<?php

namespace App\Http\Controllers;

use App\Models\JournalAction;
use App\Models\Poste;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Postes de la pharmacie (administratrice seulement). Un poste est une étiquette avec des accès cochés d'office. */
class PostesController extends Controller
{
    public function index()
    {
        return view('pages.admin.admin-postes', [
            'postes' => Poste::withCount('users')->orderBy('nom')->get(),
            'catalogue' => Permissions::CATALOGUE,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);
        $poste = Poste::create(['nom' => $data['nom'], 'direction' => $request->boolean('direction'), 'permissions' => Permissions::nettoyer($data['permissions'] ?? [])]);

        JournalAction::enregistrer('poste.cree', null, ['poste' => $poste->nom]);

        return back()->with('status', 'Poste « '.$poste->nom.' » créé.');
    }

    public function update(Request $request, Poste $poste)
    {
        $data = $this->valider($request, $poste);
        $poste->update(['nom' => $data['nom'], 'direction' => $request->boolean('direction'), 'permissions' => Permissions::nettoyer($data['permissions'] ?? [])]);

        JournalAction::enregistrer('poste.modifie', null, ['poste' => $poste->nom]);

        return back()->with('status', 'Poste « '.$poste->nom.' » modifié. Les employés déjà en place gardent leurs accès actuels.');
    }

    public function destroy(Poste $poste)
    {
        $nom = $poste->nom;
        $poste->delete(); // les employés concernés gardent leurs accès, simplement sans poste affiché

        JournalAction::enregistrer('poste.supprime', null, ['poste' => $nom]);

        return back()->with('status', 'Poste « '.$nom.' » supprimé.');
    }

    private function valider(Request $request, ?Poste $poste = null): array
    {
        return $request->validate([
            'nom' => ['required', 'string', 'max:80', Rule::unique('postes', 'nom')->ignore($poste?->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::cles())],
        ], [
            'nom.required' => 'Indiquez le nom du poste.',
            'nom.unique' => 'Ce poste existe déjà.',
        ]);
    }
}
