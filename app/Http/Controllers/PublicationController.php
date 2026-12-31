<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PublicationController extends Controller
{
    public function index(): View
    {
        $publications = Publication::publiees()
            ->orderByDesc('publie_le')
            ->orderByDesc('id')
            ->paginate(9);

        return view('pages.vitrine.sensibilisation', compact('publications'));
    }

    public function show(Publication $publication): View
    {
        $publication = Publication::publiees()
            ->whereKey($publication->getKey())
            ->firstOrFail();

        $publicationsSimilaires = Publication::publiees()
            ->where('id', '!=', $publication->getKey())
            ->orderByDesc('publie_le')
            ->limit(3)
            ->get(['id', 'titre', 'slug', 'media_path', 'media_type']);

        return view('pages.vitrine.publication', compact('publication', 'publicationsSimilaires'));
    }

    public function articlePrevention(): RedirectResponse
    {
        $publication = Publication::publiees()
            ->where('slug', Str::slug('Bien s’informer avant une consultation'))
            ->first();

        if ($publication === null) {
            return redirect()->route('sensibilisation', status: 301);
        }

        return redirect()->route('publication.show', $publication->slug, 301);
    }
}
