<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProduitRequest;
use App\Http\Requests\UpdateProduitRequest;
use App\Models\JournalAction;
use App\Models\Produit;
use App\Models\ProduitFormat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AdminCatalogueController extends Controller
{
    public function index(): View
    {
        $produits = Produit::query()
            ->with('formats')
            ->orderBy('categorie')
            ->orderBy('position')
            ->orderBy('nom')
            ->get();

        $produits->each(function (Produit $produit): void {
            if ($produit->categorie === 'miel'
                && $produit->formats->isEmpty()
                && ($produit->format !== null || $produit->prix_fcfa !== null)) {
                $produit->setRelation('formats', collect([
                    new ProduitFormat([
                        'format' => $produit->format,
                        'prix_fcfa' => $produit->prix_fcfa,
                    ]),
                ]));
            }
        });

        return view('pages.admin.admin-catalogue', compact('produits'));
    }

    public function store(StoreProduitRequest $request): RedirectResponse
    {
        $donnees = $request->validated();
        $categorie = $donnees['categorie'];
        $formats = $this->formatsForCreation($donnees, $categorie);
        $attributs = $this->attributsProduit($donnees);

        if ($categorie === 'miel' && $formats !== []) {
            $attributs['format'] = $formats[0]['format'];
            $attributs['prix_fcfa'] = $formats[0]['prix_fcfa'] ?? null;
        }

        $nouveauxChemins = [];
        $anciensChemins = [];
        $persisted = false;
        try {
            $produit = new Produit($attributs);
            $produit->forceFill(['categorie' => $categorie]);
            $this->mettreAJourMediaProduit($request, $produit, $nouveauxChemins, $anciensChemins);

            DB::transaction(function () use ($produit, $formats, &$nouveauxChemins): void {
                $produit->save();
                if ($produit->categorie === 'miel' && $formats !== []) {
                    $anciensChemins = [];
                    $this->synchroniserFormats($produit, $formats, false, $anciensChemins, $nouveauxChemins);
                }
            });
            $persisted = true;
        } finally {
            if (! $persisted) {
                $this->supprimerMediasInutilises($nouveauxChemins);
            }
        }

        JournalAction::enregistrer('produit.cree', $produit, [
            'id' => $produit->id,
            'nom' => $produit->nom,
        ]);

        return redirect()->route('admin-catalogue')->with('status', 'Le produit a été créé.');
    }

    public function update(UpdateProduitRequest $request, Produit $produit): RedirectResponse
    {
        $donnees = $request->validated();
        $formatsFournis = array_key_exists('formats', $donnees) || $request->boolean('formats_present');
        $formats = $donnees['formats'] ?? [];

        if ($produit->categorie === 'miel' && $formatsFournis && $formats === []) {
            throw ValidationException::withMessages([
                'formats' => 'Un miel doit conserver au moins un format.',
            ]);
        }

        $attributs = $this->attributsProduit($donnees);
        $anciensChemins = [];
        $nouveauxChemins = [];

        if ($produit->categorie === 'miel' && $formatsFournis && $formats !== []) {
            $attributs['format'] = $formats[0]['format'];
            $attributs['prix_fcfa'] = $formats[0]['prix_fcfa'] ?? null;
        } elseif ($produit->categorie === 'miel') {
            unset($attributs['format'], $attributs['prix_fcfa']);
        }

        $persisted = false;
        try {
            $this->mettreAJourMediaProduit($request, $produit, $nouveauxChemins, $anciensChemins);

            DB::transaction(function () use ($produit, $attributs, $donnees, $formats, $formatsFournis, &$anciensChemins, &$nouveauxChemins): void {
                $produit->fill($attributs)->save();

                if ($produit->categorie === 'miel' && $formatsFournis) {
                    $this->synchroniserFormats($produit, $formats, true, $anciensChemins, $nouveauxChemins);
                } elseif ($produit->categorie === 'miel'
                    && (array_key_exists('format', $donnees) || array_key_exists('prix_fcfa', $donnees))) {
                    $this->mettreAJourPremierFormat($produit, $donnees);
                }
            });
            $persisted = true;
        } finally {
            if (! $persisted) {
                $this->supprimerMediasInutilises($nouveauxChemins);
            }
        }

        JournalAction::enregistrer('produit.modifie', $produit, [
            'id' => $produit->id,
            'nom' => $produit->nom,
        ]);
        $this->supprimerMediasInutilises($anciensChemins);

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
        $chemins = array_filter([
            $produit->media_path,
            ...$produit->formats()->pluck('image_path')->all(),
        ]);

        JournalAction::enregistrer('produit.supprime', $produit, [
            'id' => $produit->id,
            'nom' => $produit->nom,
        ]);
        $produit->delete();
        $this->supprimerMediasInutilises($chemins);

        return redirect()->route('admin-catalogue')->with('status', 'Le produit a été supprimé.');
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>
     */
    private function attributsProduit(array $donnees): array
    {
        return array_intersect_key($donnees, array_flip([
            'nom',
            'description',
            'format',
            'prix_fcfa',
            'visible',
            'position',
        ]));
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return list<array<string, mixed>>
     */
    private function formatsForCreation(array $donnees, string $categorie): array
    {
        if ($categorie !== 'miel') {
            return [];
        }

        if (isset($donnees['formats'])) {
            return array_values($donnees['formats']);
        }

        if (filled($donnees['format'] ?? null) || isset($donnees['prix_fcfa'])) {
            return [[
                'format' => $donnees['format'] ?? '',
                'prix_fcfa' => $donnees['prix_fcfa'] ?? null,
            ]];
        }

        return [];
    }

    /**
     * @param  list<array<string, mixed>>  $formats
     * @param  list<string>  $anciensChemins
     * @param  list<string>  $nouveauxChemins
     */
    private function synchroniserFormats(
        Produit $produit,
        array $formats,
        bool $supprimerAbsents,
        array &$anciensChemins,
        array &$nouveauxChemins,
    ): void {
        $identifiantsConserves = [];

        foreach ($formats as $donnees) {
            $format = isset($donnees['id'])
                ? $produit->formats()->findOrFail($donnees['id'])
                : new ProduitFormat;

            $nouvelleImage = $donnees['image'] ?? null;
            if ($nouvelleImage instanceof UploadedFile) {
                if ($format->image_path) {
                    $anciensChemins[] = $format->image_path;
                }
                $format->image_path = $this->stockerFichier($nouvelleImage, 'formats-miel', $nouveauxChemins);
            } elseif (($donnees['remove_image'] ?? false) && $format->image_path) {
                $anciensChemins[] = $format->image_path;
                $format->image_path = null;
            }

            $format->fill([
                'format' => $donnees['format'],
                'prix_fcfa' => $donnees['prix_fcfa'] ?? null,
            ]);
            $produit->formats()->save($format);
            $identifiantsConserves[] = $format->id;
        }

        if ($supprimerAbsents) {
            $formatsASupprimer = $produit->formats()
                ->when($identifiantsConserves !== [], fn ($query) => $query->whereNotIn('id', $identifiantsConserves))
                ->get();

            foreach ($formatsASupprimer as $format) {
                if ($format->image_path) {
                    $anciensChemins[] = $format->image_path;
                }
                $format->delete();
            }
        }

        $premierFormat = $produit->formats()->first();
        $produit->forceFill([
            'format' => $premierFormat?->format,
            'prix_fcfa' => $premierFormat?->prix_fcfa,
        ])->save();
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function mettreAJourPremierFormat(Produit $produit, array $donnees): void
    {
        $format = $produit->formats()->first();

        if (! $format) {
            $format = $produit->formats()->create([
                'format' => $donnees['format'] ?? null,
                'prix_fcfa' => $donnees['prix_fcfa'] ?? null,
            ]);
        } else {
            $format->fill([
                'format' => array_key_exists('format', $donnees) ? $donnees['format'] : $format->format,
                'prix_fcfa' => array_key_exists('prix_fcfa', $donnees) ? $donnees['prix_fcfa'] : $format->prix_fcfa,
            ])->save();
        }

        $premierFormat = $produit->formats()->first();
        $produit->forceFill([
            'format' => $premierFormat?->format,
            'prix_fcfa' => $premierFormat?->prix_fcfa,
        ])->save();
    }

    /**
     * @param  list<string>  $nouveauxChemins
     * @param  list<string>  $anciensChemins
     */
    private function mettreAJourMediaProduit(
        Request $request,
        Produit $produit,
        array &$nouveauxChemins,
        array &$anciensChemins,
    ): void {
        $image = $request->file('media_image');
        $video = $request->file('media_video');

        if ($image instanceof UploadedFile || $video instanceof UploadedFile) {
            if ($produit->media_path) {
                $anciensChemins[] = $produit->media_path;
            }

            $fichier = $image instanceof UploadedFile ? $image : $video;
            $produit->media_path = $this->stockerFichier($fichier, 'produits', $nouveauxChemins);
            $produit->media_type = $image instanceof UploadedFile ? 'image' : 'video';
        } elseif ($request->boolean('supprimer_media')) {
            if ($produit->media_path) {
                $anciensChemins[] = $produit->media_path;
            }
            $produit->media_path = null;
            $produit->media_type = null;
        }
    }

    /**
     * @param  list<string>  $nouveauxChemins
     */
    private function stockerFichier(UploadedFile $fichier, string $repertoire, array &$nouveauxChemins): string
    {
        $chemin = $fichier->storePublicly($repertoire, 'public');

        if (! is_string($chemin) || $chemin === '') {
            throw new RuntimeException('Le fichier envoyé n’a pas pu être enregistré.');
        }

        $nouveauxChemins[] = $chemin;

        return $chemin;
    }

    /**
     * @param  list<string|null>  $chemins
     */
    private function supprimerMediasInutilises(array $chemins): void
    {
        $disque = Storage::disk('public');

        foreach (array_unique(array_filter($chemins)) as $chemin) {
            $utiliseParProduit = Produit::query()->where('media_path', $chemin)->exists();
            $utiliseParFormat = ProduitFormat::query()->where('image_path', $chemin)->exists();

            if (! $utiliseParProduit && ! $utiliseParFormat && $disque->exists($chemin) && ! $disque->delete($chemin)) {
                throw new RuntimeException('Un ancien média n’a pas pu être supprimé du stockage.');
            }
        }
    }
}
