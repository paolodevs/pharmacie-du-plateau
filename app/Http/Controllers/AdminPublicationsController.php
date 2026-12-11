<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicationRequest;
use App\Http\Requests\UpdatePublicationRequest;
use App\Models\JournalAction;
use App\Models\Publication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPublicationsController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'statut' => ['nullable', Rule::in(['brouillon', 'publie', 'retire'])],
        ], [
            'statut.in' => 'Le filtre de statut sélectionné est invalide.',
        ]);

        $publications = Publication::query()
            ->when($request->query('statut'), fn ($query, $statut) => $query->where('statut', $statut))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.admin-publications', compact('publications'));
    }

    public function create(): View
    {
        $publication = new Publication;

        return view('pages.admin.publication-form', compact('publication'));
    }

    public function store(StorePublicationRequest $request): RedirectResponse
    {
        $publication = new Publication($request->validated());
        $publication->forceFill([
            'cree_par_id' => $request->user()->id,
            'modifie_par_id' => $request->user()->id,
        ])->save();

        JournalAction::enregistrer('publication.creee', $publication);

        return redirect()->route('admin-publications')->with('status', 'La publication a été créée en brouillon.');
    }

    public function edit(Publication $publication): View
    {
        return view('pages.admin.publication-form', compact('publication'));
    }

    public function update(UpdatePublicationRequest $request, Publication $publication): RedirectResponse
    {
        $publication->fill($request->validated());
        $publication->forceFill(['modifie_par_id' => $request->user()->id])->save();

        JournalAction::enregistrer('publication.modifiee', $publication);

        return redirect()->route('admin-publications')->with('status', 'La publication a été modifiée.');
    }

    public function publier(Request $request, Publication $publication): RedirectResponse
    {
        $publication->publier();
        $publication->forceFill(['modifie_par_id' => $request->user()->id])->save();

        JournalAction::enregistrer('publication.publiee', $publication);

        return back()->with('status', 'La publication est en ligne.');
    }

    public function retirer(Request $request, Publication $publication): RedirectResponse
    {
        $publication->retirer();
        $publication->forceFill(['modifie_par_id' => $request->user()->id])->save();

        JournalAction::enregistrer('publication.retiree', $publication);

        return back()->with('status', 'La publication a été retirée du site.');
    }

    public function brouillon(Request $request, Publication $publication): RedirectResponse
    {
        $publication->remettreEnBrouillon();
        $publication->forceFill(['modifie_par_id' => $request->user()->id])->save();

        JournalAction::enregistrer('publication.modifiee', $publication);

        return back()->with('status', 'La publication a été remise en brouillon.');
    }

    public function destroy(Publication $publication): RedirectResponse
    {
        abort_if($publication->statut === 'publie', 403);

        JournalAction::enregistrer('publication.supprimee', $publication);
        $publication->delete();

        return redirect()->route('admin-publications')->with('status', 'La publication a été supprimée.');
    }
}
