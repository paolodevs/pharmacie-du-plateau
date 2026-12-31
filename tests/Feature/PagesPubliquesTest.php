<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PagesPubliquesTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_pages_get_publiques_de_route_list_ne_retournent_pas_d_erreur_500(): void
    {
        Artisan::call('route:list', ['--json' => true, '--except-vendor' => true]);
        $routes = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        foreach ($routes as $route) {
            if (! str_contains($route['method'], 'GET') || in_array('auth', $route['middleware'], true)) {
                continue;
            }

            $uri = preg_replace('/\{[^}]+\??\}/', 'audit-placeholder', $route['uri']);
            $response = $this->get('/'.ltrim($uri, '/'));

            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "GET /{$uri} a retourné une erreur serveur.",
            );
        }
    }

    public function test_mes_commandes_precise_que_le_service_concerne_le_miel(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->get(route('mes-commandes'))
            ->assertOk()
            ->assertSee('Les commandes de cette page concernent uniquement le miel.')
            ->assertSee('Commandes transmises')
            ->assertSee(route('miel'), false)
            ->assertDontSee('Disponible au retrait');
    }

    public function test_messagerie_est_reservee_aux_clients_connectes_et_verifies(): void
    {
        $this->get(route('messagerie'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('messagerie'))
            ->assertOk()
            ->assertSee('Ma messagerie');
    }

    public function test_la_route_de_transmission_est_supprimee_et_contact_reste_informatif(): void
    {
        $this->assertFalse(Route::has('transmission-pro'));

        $this->get(route('contact'))
            ->assertOk()
            ->assertDontSee('<form', false)
            ->assertSee('Le formulaire de contact en ligne n’est pas encore disponible.');

        foreach (File::allFiles(resource_path('views')) as $vue) {
            $this->assertStringNotContainsString(
                'data-demo-form',
                File::get($vue->getPathname()),
                $vue->getRelativePathname(),
            );
        }
    }

    public function test_les_erreurs_de_validation_sont_en_francais(): void
    {
        app()->setLocale('fr');
        $validator = Validator::make(['titre' => ''], ['titre' => 'required']);

        $this->assertSame('Le champ titre est obligatoire.', $validator->errors()->first('titre'));
    }
}
