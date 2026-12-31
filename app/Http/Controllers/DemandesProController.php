<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransfererDemandeRequest;
use App\Models\CommandeMiel;
use App\Models\Demande;
use App\Models\DemandeTransfert;
use App\Models\JournalAction;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    public function show(Request $request, Demande $demande): View
    {
        $demande->load(['client:id,name', 'prisePar:id,name', 'transferts']);
        $user = $request->user();
        $peutTransferer = $demande->statut === 'en_cours'
            && ($demande->prise_par_id === $user->id || $user->isAdmin());
        $destinataires = collect();

        if ($peutTransferer) {
            $destinataires = User::query()
                ->where('role', 'employe')
                ->where('actif', true)
                ->where('id', '<>', $demande->prise_par_id)
                ->orderBy('name')
                ->get(['id', 'name', 'permissions'])
                ->filter(fn (User $employe): bool => $employe->aPermission('demandes.repondre'));
        }

        return view('pages.professionnel.demande', [
            'demande' => $demande,
            'estMoi' => $demande->prise_par_id === $user->id,
            'peutTransferer' => $peutTransferer,
            'destinataires' => $destinataires,
        ]);
    }

    /** Données de l'alerte : seulement le type et l'heure, aucune donnée de santé ni identité. */
    public function alertes(Request $request): JsonResponse
    {
        $user = $request->user();
        $peutVoirDemandes = $user->aPermission('demandes.repondre');
        $peutVoirCommandes = $user->aPermission('catalogue.gerer');

        abort_unless($peutVoirDemandes || $peutVoirCommandes, 403);

        $demandesAlerteQuery = $peutVoirDemandes
            ? Demande::query()->where(function ($query) use ($user): void {
                $query->where('statut', 'nouvelle')
                    ->orWhere(function ($queryAssignee) use ($user): void {
                        $queryAssignee
                            ->where('statut', 'en_cours')
                            ->where('prise_par_id', $user->id);
                    });
            })
            : null;
        $totalDemandesAlerte = $demandesAlerteQuery?->count() ?? 0;
        $demandesAlerte = $demandesAlerteQuery
            ? (clone $demandesAlerteQuery)->orderByDesc('created_at')->limit(5)->get()
            : collect();
        $commandes = $peutVoirCommandes
            ? CommandeMiel::where('statut', 'en_attente')->orderByDesc('created_at')->limit(5)->get()
            : collect();

        return response()->json([
            'total' => $totalDemandesAlerte,
            'demandes' => $demandesAlerte->map(fn (Demande $d) => [
                'id' => $d->id,
                'type' => $d->libelleType(),
                'quand' => $d->created_at->format('H:i'),
                'url' => route('demandes.show', $d),
            ])->values(),
            'total_commandes' => $peutVoirCommandes
                ? CommandeMiel::where('statut', 'en_attente')->count()
                : 0,
            'commandes' => $commandes->map(fn (CommandeMiel $commande) => [
                'id' => $commande->id,
                'quand' => $commande->created_at->format('H:i'),
                'url' => route('admin-commandes-miel'),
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

    public function transferer(TransfererDemandeRequest $request, Demande $demande): RedirectResponse
    {
        $donnees = $request->validated();
        $acteur = $request->user();

        DB::transaction(function () use ($donnees, $acteur, $demande): void {
            $demande = Demande::query()->lockForUpdate()->findOrFail($demande->id);

            if ($demande->statut !== 'en_cours'
                || ($demande->prise_par_id !== $acteur->id && ! $acteur->isAdmin())) {
                throw ValidationException::withMessages([
                    'demande' => 'Seule la personne responsable ou l’administratrice peut transférer cette demande en cours.',
                ]);
            }

            $nouveauResponsable = User::query()
                ->whereKey($donnees['nouveau_responsable_id'])
                ->where('role', 'employe')
                ->where('actif', true)
                ->lockForUpdate()
                ->first();

            if ($nouveauResponsable === null || ! $nouveauResponsable->aPermission('demandes.repondre')) {
                throw ValidationException::withMessages([
                    'nouveau_responsable_id' => 'Choisissez un employé actif autorisé à répondre aux demandes.',
                ]);
            }

            if ($nouveauResponsable->id === $demande->prise_par_id) {
                throw ValidationException::withMessages([
                    'nouveau_responsable_id' => 'Choisissez un autre membre du personnel.',
                ]);
            }

            $ancienResponsable = $demande->prisePar()->first();
            $demande->forceFill(['prise_par_id' => $nouveauResponsable->id])->save();

            DemandeTransfert::create([
                'demande_id' => $demande->id,
                'ancien_responsable_user_id' => $ancienResponsable?->id,
                'ancien_responsable_nom' => $ancienResponsable?->name ?? 'Compte supprimé',
                'nouveau_responsable_user_id' => $nouveauResponsable->id,
                'nouveau_responsable_nom' => $nouveauResponsable->name,
                'acteur_user_id' => $acteur->id,
                'acteur_nom' => $acteur->name,
                'motif' => $donnees['motif'] ?? null,
            ]);

            JournalAction::enregistrer('demande.transferee', $demande, [
                'ancien_responsable' => $ancienResponsable?->name,
                'nouveau_responsable' => $nouveauResponsable->name,
            ]);
        });

        return redirect()->route('file-pro')->with('status', 'La demande a été transférée à un membre de l’équipe.');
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
