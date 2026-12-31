<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Horaire;
use App\Models\User;
use App\Notifications\NouveauMessageMessagerie;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class MessagerieClientController extends Controller
{
    public function index(Request $request): View
    {
        $client = $this->clientConnecte($request);
        $conversations = $client->conversationsClient()
            ->with('responsable:id,name')
            ->withCount(['messages as messages_non_lus' => function (Builder $query) use ($client): void {
                $query->where('auteur_role', 'personnel')
                    ->whereDoesntHave('lectures', fn (Builder $lectures) => $lectures->where('user_id', $client->id));
            }])
            ->latest('updated_at')
            ->paginate(20);

        return view('pages.client.messagerie.index', [
            'conversations' => $conversations,
            'horaires' => Horaire::resume(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $client = $this->clientConnecte($request);
        $data = $request->validate([
            'contenu' => ['required', 'string', 'max:5000'],
        ], [
            'contenu.required' => 'Écrivez un premier message.',
            'contenu.max' => 'Le message ne peut pas dépasser 5 000 caractères.',
        ]);

        $conversation = DB::transaction(function () use ($client, $data): Conversation {
            $conversation = Conversation::create([
                'client_id' => $client->id,
                'statut' => 'envoyee',
            ]);
            $conversation->messages()->create([
                'auteur_id' => $client->id,
                'auteur_role' => 'client',
                'contenu' => trim($data['contenu']),
            ]);

            return $conversation;
        });

        $this->notifierPersonnel($conversation);

        return redirect()->route('messagerie.show', $conversation)
            ->with('status', 'Votre message a été envoyé à la pharmacie.');
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $client = $this->clientConnecte($request);
        $this->verifierProprietaire($conversation, $client);
        $messages = $conversation->messages()->with('auteur:id,name')->latest('id')->paginate(50);

        DB::transaction(function () use ($client, $conversation, $messages): void {
            $verrouillee = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            $verrouillee->marquerCommeLusPar($client, $messages->getCollection());
        });

        $messages->setCollection($messages->getCollection()->reverse()->values());
        $conversation->load(['responsable:id,name', 'fermeePar:id,name']);

        return view('pages.client.messagerie.show', [
            'conversation' => $conversation,
            'messages' => $messages,
            'horaires' => Horaire::resume(),
        ]);
    }

    public function storeMessage(Request $request, Conversation $conversation): RedirectResponse
    {
        $client = $this->clientConnecte($request);
        $this->verifierProprietaire($conversation, $client);
        $data = $request->validate([
            'contenu' => ['required', 'string', 'max:5000'],
        ], [
            'contenu.required' => 'Écrivez votre message.',
            'contenu.max' => 'Le message ne peut pas dépasser 5 000 caractères.',
        ]);

        DB::transaction(function () use ($client, $conversation, $data): void {
            $verrouillee = Conversation::query()->where('client_id', $client->id)
                ->lockForUpdate()
                ->findOrFail($conversation->id);

            if ($verrouillee->estCloturee()) {
                throw ValidationException::withMessages([
                    'conversation' => 'Cette conversation est clôturée et ne peut plus recevoir de message.',
                ]);
            }

            $verrouillee->messages()->create([
                'auteur_id' => $client->id,
                'auteur_role' => 'client',
                'contenu' => trim($data['contenu']),
            ]);

            if (in_array($verrouillee->statut, ['en_attente', 'reponse_disponible'], true)) {
                $verrouillee->forceFill(['statut' => 'en_cours'])->save();
            } else {
                $verrouillee->touch();
            }
        });

        $this->notifierPersonnel($conversation);

        return redirect()->route('messagerie.show', $conversation)
            ->with('status', 'Votre message a été envoyé à la pharmacie.');
    }

    public function close(Request $request, Conversation $conversation): RedirectResponse
    {
        $client = $this->clientConnecte($request);
        $this->verifierProprietaire($conversation, $client);

        DB::transaction(function () use ($client, $conversation): void {
            $verrouillee = Conversation::query()->where('client_id', $client->id)
                ->lockForUpdate()
                ->findOrFail($conversation->id);

            if (! $verrouillee->estCloturee()) {
                $verrouillee->cloturerPar($client);
            }
        });

        return redirect()->route('messagerie.show', $conversation)
            ->with('status', 'La conversation a été clôturée.');
    }

    private function clientConnecte(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'client' && $user->actif, 403);

        return $user;
    }

    private function verifierProprietaire(Conversation $conversation, User $client): void
    {
        abort_unless($conversation->client_id === $client->id, 404);
    }

    private function notifierPersonnel(Conversation $conversation): void
    {
        $personnel = User::query()
            ->where('actif', true)
            ->whereIn('role', ['admin', 'employe'])
            ->get()
            ->filter(fn (User $user): bool => $user->isAdmin() || $user->aPermission('demandes.repondre'));

        Notification::send($personnel, new NouveauMessageMessagerie($conversation->id));
    }
}
