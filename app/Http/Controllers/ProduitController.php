<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Contracts\View\View;

class ProduitController extends Controller
{
    public function catalogue(): View
    {
        $produits = Produit::visibles()
            ->where('categorie', 'catalogue')
            ->orderBy('position')
            ->orderBy('nom')
            ->get();

        return view('pages.vitrine.catalogue', compact('produits'));
    }

    public function miel(): View
    {
        $produits = Produit::visibles()
            ->with('formats')
            ->where('categorie', 'miel')
            ->orderBy('position')
            ->orderBy('nom')
            ->get();

        return view('pages.vitrine.miel', compact('produits'));
    }
}
