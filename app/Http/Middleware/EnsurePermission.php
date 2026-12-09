<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protège une page par un accès précis : ->middleware('permission:horaires.gerer').
 * L'administratrice passe toujours ; un employé doit avoir l'accès coché ; un client n'entre jamais.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->actif && $user->estPersonnel() && collect($permissions)->every(fn ($p) => $user->aPermission($p)),
            403
        );

        return $next($request);
    }
}
