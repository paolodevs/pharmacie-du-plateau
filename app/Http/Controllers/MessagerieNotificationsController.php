<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessagerieNotificationsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User
            && ($user->role === 'client' || ($user->estPersonnel() && $user->aPermission('demandes.repondre'))),
            403
        );

        $messages = Message::query()
            ->where('auteur_role', $user->role === 'client' ? 'personnel' : 'client')
            ->whereHas('conversation', function (Builder $query) use ($user): void {
                $query->where('statut', '!=', 'cloturee');

                if ($user->role === 'client') {
                    $query->where('client_id', $user->id);
                }
            })
            ->whereDoesntHave('lectures', fn (Builder $query) => $query->where('user_id', $user->id));
        $dernierMessageNonLu = (clone $messages)->max('id');

        return response()->json([
            'total_messages' => $messages->count(),
            'dernier_message_non_lu' => $dernierMessageNonLu,
        ])->header('Cache-Control', 'no-store, private');
    }
}
