<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Horaire;
use App\Models\User;
use App\Notifications\ReponseMessagerieDisponible;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessagerieProController extends Controller
{
    public function index(Request $request): View
    {
        $personnel = $this->personnelConnecte($request);
        $conversations = Conversation::query()
            ->with(['client:id,name', 'responsable:id,name'])
            ->withCount(['messages as messages_non_lus' => function (Builder $query) use ($personnel): void {
                $query->where('auteur_role', 'client')
                    ->whereDoesntHave('lectures', fn (Builder $lectures) => $lectures->where('user_id', $personnel->id));
            }])
            ->orderByRaw("CASE WHEN statut = 'cloturee' THEN 1 ELSE 0 END")
            ->latest('updated_at')
            ->paginate(30);

        return view('pages.professionnel.messagerie.index', [
            'conversations' => $conversations,
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $personnel = $this->personnelConnecte($request);
        $messages = $conversation->messages()->with('auteur:id,name')->latest('id')->paginate(50);

        DB::transaction(function () use ($personnel, $conversation, $messages): void {
            $verrouillee = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $verrouillee->marquerCommeLusPar($personnel, $messages->getCollection());
        });

        $messages->setCollection($messages->getCollection()->reverse()->values());
        $conversation->load(['client:id,name,email,actif,supprime_le', 'responsable:id,name', 'fermeePar:id,name']);

        return view('pages.professionnel.messagerie.show', [
            'conversation' => $conversation,
            'messages' => $messages,
            'peutRepondre' => $personnel->isAdmin() || $conversation->responsable_id === $personnel->id,
            'horaires' => Horaire::resume(),
        ]);
    }

    public function prendre(Request $request, Conversation $conversation): RedirectResponse
    {
        $personnel = $this->personnelConnecte($request);

        DB::transaction(function () use ($personnel, $conversation): void {
            $verrouillee = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);

            if ($verrouillee->estCloturee()) {
                throw ValidationException::withMessages([
                    'conversation' => 'Une conversation clôturée ne peut pas être reprise.',
                ]);
            }

            $statut = in_array($verrouillee->statut, ['envoyee', 'en_attente'], true)
                ? 'en_cours'
                : $verrouillee->statut;

            $verrouillee->forceFill([
                'responsable_id' => $personnel->id,
                'statut' => $statut,
            ])->save();
        });

        return redirect()->route('messagerie-pro.show', $conversation)
            ->with('status', 'Vous êtes maintenant responsable de cette conversation.');
    }

    public function reprendre(Request $request, Conversation $conversation): RedirectResponse
    {
        $personnel = $this->personnelConnecte($request);

        DB::transaction(function () use ($personnel, $conversation): void {
            $verrouillee = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);

            if ($verrouillee->estCloturee()) {
                throw ValidationException::withMessages([
                    'conversation' => 'Une conversation clôturée ne peut pas être reprise.',
                ]);
            }

            if ($verrouillee->statut !== 'en_attente'
                || ($verrouillee->responsable_id !== $personnel->id && ! $personnel->isAdmin())) {
                throw ValidationException::withMessages([
                    'conversation' => 'Seule la personne responsable ou l’administratrice peut reprendre cette conversation en attente.',
                ]);
            }

            $verrouillee->forceFill(['statut' => 'en_cours'])->save();
        });

        return redirect()->route('messagerie-pro.show', $conversation)
            ->with('status', 'La conversation est de nouveau en cours.');
    }

    public function repondre(Request $request, Conversation $conversation): RedirectResponse
    {
        $personnel = $this->personnelConnecte($request);
        $data = $request->validate([
            'contenu' => ['required', 'string', 'max:5000'],
            'demande_precision' => ['nullable', 'boolean'],
        ], [
            'contenu.required' => 'Écrivez une réponse au client.',
            'contenu.max' => 'Le message ne peut pas dépasser 5 000 caractères.',
            'demande_precision.boolean' => 'La demande de précision sélectionnée n’est pas valide.',
        ]);

        $client = DB::transaction(function () use ($personnel, $conversation, $data): User {
            $verrouillee = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);

            if ($verrouillee->estCloturee()) {
                throw ValidationException::withMessages([
                    'conversation' => 'Cette conversation est clôturée et ne peut plus recevoir de message.',
                ]);
            }

            if (! $personnel->isAdmin() && $verrouillee->responsable_id !== $personnel->id) {
                throw ValidationException::withMessages([
                    'conversation' => 'Prenez en charge cette conversation avant d’y répondre.',
                ]);
            }

            $verrouillee->messages()->create([
                'auteur_id' => $personnel->id,
                'auteur_role' => 'personnel',
                'contenu' => trim($data['contenu']),
                'demande_precision' => filter_var($data['demande_precision'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ]);
            $verrouillee->forceFill([
                'responsable_id' => $personnel->id,
                'statut' => 'reponse_disponible',
            ])->save();

            return $verrouillee->client()->firstOrFail();
        });

        if ($client->actif && $client->supprime_le === null) {
            $client->notify(new ReponseMessagerieDisponible($conversation->id));
        }

        return redirect()->route('messagerie-pro.show', $conversation)
            ->with('status', 'Votre réponse a été envoyée au client.');
    }

    public function close(Request $request, Conversation $conversation): RedirectResponse
    {
        $personnel = $this->personnelConnecte($request);

        DB::transaction(function () use ($personnel, $conversation): void {
            $verrouillee = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);

            if (! $verrouillee->estCloturee()) {
                $verrouillee->cloturerPar($personnel);
            }
        });

        return redirect()->route('messagerie-pro.show', $conversation)
            ->with('status', 'La conversation a été clôturée.');
    }

    private function personnelConnecte(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->estPersonnel() && $user->aPermission('demandes.repondre'), 403);

        return $user;
    }
}
