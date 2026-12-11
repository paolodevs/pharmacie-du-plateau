<?php

namespace App\Http\Middleware;

use App\Models\LotEssai;
use App\Support\Essai\GardeBaseEssai;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ModeEssaiLocal
{
    public function __construct(private GardeBaseEssai $garde) {}

    public function handle(Request $request, \Closure $next): Response
    {
        if (! $this->garde->configurationCible()) {
            return $next($request);
        }

        try {
            $empreinte = $this->garde->empreinteAutorisee();
            $nomConnexion = config('essai.connection');

            if (
                ! Schema::connection($nomConnexion)->hasTable('essai_lots')
                || ! Schema::connection($nomConnexion)->hasTable('essai_traces')
            ) {
                abort(503, 'La base locale d’essai doit être préparée avant son utilisation.');
            }
        } catch (QueryException|RuntimeException $exception) {
            abort(503, 'L’identité de la base locale d’essai ne peut pas être vérifiée.');
        }

        config([
            'cache.default' => 'array',
            'mail.default' => 'array',
            'queue.default' => 'sync',
            'session.driver' => 'cookie',
        ]);

        $this->refuserAdresseNonFictive($request);

        $connexion = DB::connection($nomConnexion);

        return $connexion->transaction(function () use ($empreinte, $next, $request): Response {
            $lots = LotEssai::query()
                ->where('empreinte_base', $empreinte)
                ->whereIn('etat', ['actif', 'nettoyage', 'nettoyage_fichiers'])
                ->lockForUpdate()
                ->limit(2)
                ->get();

            if ($lots->count() > 1) {
                abort(503, 'Plusieurs lots d’essai empêchent de sécuriser le mode essai.');
            }

            $lot = $lots->first();

            if ($lot?->etat === 'nettoyage' || $lot?->etat === 'nettoyage_fichiers') {
                abort(503, 'Le nettoyage du lot d’essai est en cours; réessayez plus tard.');
            }

            return $next($request);
        });
    }

    private function refuserAdresseNonFictive(Request $request): void
    {
        if (! in_array($request->route()?->getName(), ['register.store', 'comptes.store', 'profil.update'], true)) {
            return;
        }

        if (! $request->exists('email')) {
            return;
        }

        $domaineAttendu = '@'.strtolower((string) config('essai.email_domain'));
        $email = strtolower(trim((string) $request->input('email')));

        if (! str_ends_with($email, $domaineAttendu)) {
            throw ValidationException::withMessages([
                'email' => 'En mode essai, utilisez exclusivement une adresse fictive du domaine réservé .test.',
            ]);
        }
    }
}
