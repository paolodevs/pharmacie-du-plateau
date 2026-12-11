<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use App\Models\JournalAction;
use Illuminate\Http\Request;

/**
 * Côté personnel (accès « demandes.repondre ») : file des demandes, prise en charge, réponse.
 * L'ordonnance n'est visible que par la personne qui a pris la demande en charge.
 * Le journal ne contient jamais le contenu d'une demande ni d'une ordonnance.
 */
class DemandesProController extends Controller
{
    public function index()
    {
        return view('pages.professionnel.file-pro', [
            'aTraiter' => Demande::aTraiter()->with(['client:id,name', 'prisePar:id,name'])->orderBy('created_at')->get(),
            'traitees' => Demande::where('statut', 'traitee')->with(['client:id,name', 'prisePar:id,name'])->latest('traitee_le')->limit(20)->get(),
        ]);
    }

    public function show(Request $request, Demande $demande)
    {
        $demande->load(['client:id,name', 'prisePar:id,name']);

        return view('pages.professionnel.demande', [
            'demande' => $demande,
            'estMoi' => $demande->prise_par_id === $request->user()->id,
        ]);
    }

    /** Données de l'alerte : seulement le type et l'heure, aucune donnée de santé ni identité. */
    public function alertes()
    {
        $nouvelles = Demande::where('statut', 'nouvelle')->orderByDesc('created_at')->limit(5)->get();

        return response()->json([
            'total' => Demande::where('statut', 'nouvelle')->count(),
            'demandes' => $nouvelles->map(fn (Demande $d) => [
                'id' => $d->id,
                'type' => $d->libelleType(),
                'quand' => $d->created_at->format('H:i'),
                'url' => route('demandes.show', $d),
            ])->values(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function prendre(Request $request, Demande $demande)
    {
        if (! $demande->prendrePar($request->user())) {
            $demande->refresh()->load('prisePar:id,name');

            return redirect()->route('file-pro')->withErrors(['demande' => 'Cette demande est déjà prise en charge'.($demande->prisePar ? ' par '.$demande->prisePar->name : '').'.']);
        }

        JournalAction::enregistrer('demande.prise', $demande, ['type' => $demande->type]);

        return redirect()->route('demandes.show', $demande);
    }

    public function liberer(Request $request, Demande $demande)
    {
        $user = $request->user();

        if ($demande->statut !== 'en_cours' || ($demande->prise_par_id !== $user->id && ! $user->isAdmin())) {
            return back()->withErrors(['demande' => 'Vous ne pouvez pas libérer cette demande.']);
        }

        $demande->forceFill(['statut' => 'nouvelle', 'prise_par_id' => null, 'prise_le' => null])->save();
        JournalAction::enregistrer('demande.liberee', $demande);

        return redirect()->route('file-pro')->with('status', 'La demande est de nouveau disponible pour l’équipe.');
    }

    public function repondre(Request $request, Demande $demande)
    {
        if ($demande->statut !== 'en_cours' || $demande->prise_par_id !== $request->user()->id) {
            return back()->withErrors(['demande' => 'Seule la personne qui a pris la demande en charge peut y répondre.']);
        }

        $data = $request->validate([
            'reponse' => ['required', 'string', 'max:1500'],
        ], [
            'reponse.required' => 'Écrivez la réponse pour le client.',
            'reponse.max' => 'La réponse est trop longue (1500 caractères maximum).',
        ]);

        $demande->forceFill(['statut' => 'traitee', 'reponse' => $data['reponse'], 'traitee_le' => now()])->save();
        $ordonnanceSupprimee = $demande->supprimerOrdonnance();

        JournalAction::enregistrer('demande.traitee', $demande, ['type' => $demande->type]);

        $message = $ordonnanceSupprimee
            ? 'Réponse envoyée au client. L’ordonnance a été supprimée.'
            : 'Réponse envoyée, mais l\'ordonnance n\'a pas pu être supprimée : prévenez l\'administratrice.';

        return redirect()->route('file-pro')->with('status', $message);
    }

    /** Affiche l'ordonnance (jamais d'adresse publique) : seulement pour la personne qui a pris la demande. */
    public function ordonnance(Request $request, Demande $demande)
    {
        abort_unless(
            $demande->statut === 'en_cours'
            && $demande->prise_par_id === $request->user()->id
            && $demande->ordonnance_chemin !== null
            && Demande::disque()->exists($demande->ordonnance_chemin),
            403
        );

        return Demande::disque()->response($demande->ordonnance_chemin, null, [
            'Content-Type' => $demande->ordonnance_mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="ordonnance"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
