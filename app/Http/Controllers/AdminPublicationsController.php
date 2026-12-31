<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicationRequest;
use App\Http\Requests\UpdatePublicationRequest;
use App\Models\JournalAction;
use App\Models\Publication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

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
        $publication = new Publication($request->safe()->only(['titre', 'resume', 'contenu']));
        $media = $this->uploadMedia($request);
        $mediaSaved = false;

        try {
            $publication->forceFill([
                'cree_par_id' => $request->user()->id,
                'modifie_par_id' => $request->user()->id,
                'media_path' => $media['path'] ?? null,
                'media_type' => $media['type'] ?? null,
            ]);

            if (! $publication->save()) {
                throw new RuntimeException('La publication n’a pas pu être enregistrée.');
            }

            $mediaSaved = true;
        } finally {
            if (! $mediaSaved && $media !== null) {
                $this->deleteMediaIfUnused($media['path']);
            }
        }

        JournalAction::enregistrer('publication.creee', $publication);

        return redirect()->route('admin-publications')->with('status', 'La publication a été créée en brouillon.');
    }

    public function edit(Publication $publication): View
    {
        return view('pages.admin.publication-form', compact('publication'));
    }

    public function update(UpdatePublicationRequest $request, Publication $publication): RedirectResponse
    {
        $media = $this->uploadMedia($request);
        $ancienCheminMedia = $publication->media_path;
        $mediaSaved = false;

        try {
            $publication->fill($request->safe()->only(['titre', 'resume', 'contenu']));
            $attributs = ['modifie_par_id' => $request->user()->id];

            if ($media !== null) {
                $attributs['media_path'] = $media['path'];
                $attributs['media_type'] = $media['type'];
            } elseif ($request->boolean('supprimer_media')) {
                $attributs['media_path'] = null;
                $attributs['media_type'] = null;
            }

            $publication->forceFill($attributs);

            if (! $publication->save()) {
                throw new RuntimeException('La publication n’a pas pu être enregistrée.');
            }

            $mediaSaved = true;
        } finally {
            if (! $mediaSaved && $media !== null) {
                $this->deleteMediaIfUnused($media['path']);
            }
        }

        JournalAction::enregistrer('publication.modifiee', $publication);

        if ($ancienCheminMedia !== null && $ancienCheminMedia !== $publication->media_path) {
            $this->deleteMediaIfUnused($ancienCheminMedia);
        }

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

        $cheminMedia = $publication->media_path;
        JournalAction::enregistrer('publication.supprimee', $publication);
        $publication->delete();

        if ($cheminMedia !== null) {
            $this->deleteMediaIfUnused($cheminMedia);
        }

        return redirect()->route('admin-publications')->with('status', 'La publication a été supprimée.');
    }

    /**
     * @return array{path: string, type: 'image'|'video'}|null
     */
    private function uploadMedia(Request $request): ?array
    {
        $image = $request->file('image_publication');
        $video = $request->file('video_publication');
        $file = $image ?? $video;

        if ($file === null) {
            return null;
        }

        if (! $file instanceof UploadedFile) {
            throw new RuntimeException('Le fichier média transmis est invalide.');
        }

        $path = $file->storePublicly('publications', 'public');

        if ($path === false) {
            throw new RuntimeException('Le média n’a pas pu être enregistré.');
        }

        return [
            'path' => $path,
            'type' => $image !== null ? 'image' : 'video',
        ];
    }

    private function deleteMediaIfUnused(string $path): void
    {
        if (Publication::query()->where('media_path', $path)->exists()) {
            return;
        }

        if (! Storage::disk('public')->delete($path)) {
            throw new RuntimeException('Le fichier média inutilisé n’a pas pu être supprimé.');
        }
    }
}
