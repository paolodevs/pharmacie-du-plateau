<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve une route à certains rôles :   ->middleware(['auth', 'role:admin'])   ou   'role:admin,employe'
 * Un visiteur non connecté est renvoyé vers la connexion par le middleware "auth" ; un compte connecté sans le bon rôle reçoit une erreur 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && $user->actif && in_array($user->role, $roles, true), 403);

        return $next($request);
    }
}
