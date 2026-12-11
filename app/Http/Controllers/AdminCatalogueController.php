<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProduitRequest;
use App\Http\Requests\UpdateProduitRequest;
use App\Models\JournalAction;
use App\Models\Produit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminCatalogueController extends Controller
{
    public function index(): View
    {
        $produits = Produit::query()
            ->orderBy('categorie')
            ->orderBy('position')
            ->orderBy('nom')
            ->get();

        return view('pages.admin.admin-catalogue', compact('produits'));
    }

    public function store(StoreProduitRequest $request): RedirectResponse
    {
        $donnees = $request->validated();
        $categorie = $donnees['categorie'];
        unset($donnees['categorie']);

        $produit = new Produit($donnees);
        $produit->forceFill(['categorie' => $categorie])->save();

        JournalAction::enregistrer('produit.cree', $produit, [
            'id' => $produit->id,
            'nom' => $produit->nom,
        ]);

        return redirect()->route('admin-catalogue')->with('status', 'Le produit a été créé.');
    }

    public function update(UpdateProduitRequest $request, Produit $produit): RedirectResponse
    {
        $produit->update($request->validated());

        JournalAction::enregistrer('produit.modifie', $produit, [
            'id' => $produit->id,
            'nom' => $produit->nom,
        ]);

        return redirect()->route('admin-catalogue')->with('status', 'Le produit a été modifié.');
    }

    public function visibilite(Request $request, Produit $produit): RedirectResponse
    {
        $produit->forceFill(['visible' => ! $produit->visible])->save();

        JournalAction::enregistrer('produit.modifie', $produit, [
            'id' => $produit->id,
            'nom' => $produit->nom,
        ]);

        return redirect()->route('admin-catalogue')->with('status', 'La visibilité du produit a été modifiée.');
    }

    public function destroy(Produit $produit): RedirectResponse
    {
        JournalAction::enregistrer('produit.supprime', $produit, [
            'id' => $produit->id,
            'nom' => $produit->nom,
        ]);
        $produit->delete();

        return redirect()->route('admin-catalogue')->with('status', 'Le produit a été supprimé.');
    }
}
