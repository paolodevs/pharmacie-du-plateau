<?php

use App\Http\Middleware\EnsureClientEmailIsVerified;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForcerChangementMotDePasse;
use App\Http\Middleware\VerifierCompteActif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // "role:admin" ou "role:admin,employe" dans les routes
        $middleware->alias([
            'role' => EnsureRole::class,
            'permission' => EnsurePermission::class,
            'client.verified' => EnsureClientEmailIsVerified::class,
        ]);

        // Vérifié à chaque requête web : un compte désactivé est déconnecté immédiatement.
        $middleware->appendToGroup('web', VerifierCompteActif::class);

        // Mot de passe provisoire : la personne est envoyée sur la page « changer mon mot de passe ».
        $middleware->appendToGroup('web', ForcerChangementMotDePasse::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
