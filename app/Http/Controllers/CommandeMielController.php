<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommandeMielRequest;
use App\Models\CommandeMiel;
use App\Models\JournalAction;
use App\Models\Produit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommandeMielController extends Controller
{
    public function index(): View
    {
        $commandes = CommandeMiel::query()
            ->where('user_id', auth()->id())
            ->with('historiques')
            ->latest()
            ->paginate(10);

        return view('pages.client.mes-commandes', compact('commandes'));
    }

    public function store(StoreCommandeMielRequest $request): RedirectResponse
    {
        $donnees = $request->validated();
        $client = $request->user();

        DB::transaction(function () use ($donnees, $client): void {
            $produit = Produit::query()
                ->whereKey($donnees['produit_id'])
                ->where('categorie', 'miel')
                ->where('visible', true)
                ->lockForUpdate()
                ->first();

            if ($produit === null) {
                throw ValidationException::withMessages([
                    'produit_id' => 'Ce miel n’est plus disponible à la commande en ligne.',
                ]);
            }

            $formats = $produit->formats()->lockForUpdate()->get();
            $format = null;

            if ($formats->isNotEmpty()) {
                $format = $formats->firstWhere('id', (int) ($donnees['produit_format_id'] ?? 0));

                if ($format === null) {
                    throw ValidationException::withMessages([
                        'produit_format_id' => 'Choisissez un format de ce miel.',
                    ]);
                }
            } elseif (isset($donnees['produit_format_id'])) {
                throw ValidationException::withMessages([
                    'produit_format_id' => 'Ce miel ne propose pas ce format.',
                ]);
            }

            $prixUnitaire = $format !== null ? $format->prix_fcfa : $produit->prix_fcfa;
            $quantite = (int) $donnees['quantite'];
            $commande = CommandeMiel::create([
                'user_id' => $client->id,
                'produit_id' => $produit->id,
                'produit_format_id' => $format?->id,
                'produit_nom' => $produit->nom,
                'format_nom' => $format?->format ?: ($produit->format ?: $produit->nom),
                'quantite' => $quantite,
                'prix_unitaire_fcfa' => $prixUnitaire,
                'montant_total_fcfa' => $prixUnitaire === null ? null : $prixUnitaire * $quantite,
                'statut' => 'en_attente',
            ]);

            $commande->historiques()->create([
                'ancien_statut' => null,
                'nouveau_statut' => 'en_attente',
                'acteur_user_id' => $client->id,
            ]);

            JournalAction::enregistrer('commande_miel.creee', $commande);
        });

        return redirect()->route('mes-commandes')
            ->with('status', 'Votre commande de miel a été transmise à la pharmacie.');
    }
}
