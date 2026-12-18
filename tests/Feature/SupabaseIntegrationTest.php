<?php

namespace Tests\Feature;

use App\Mail\RegistrationEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupabaseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://example-project.supabase.co',
            'services.supabase.key' => 'test-anon-key',
            'services.supabase.table' => 'concert_registrations',
        ]);
    }

    public function test_user_can_sign_up_login_and_logout_via_supabase_auth(): void
    {
        Http::preventStrayRequests();

        Http::fake([
            'example-project.supabase.co/auth/v1/signup' => Http::response([
                'access_token' => 'supabase-jwt-signup',
                'user' => [
                    'id' => 'user-uuid-1',
                    'email' => 'swiftie@example.com',
                    'user_metadata' => ['full_name' => 'Alison Swift'],
                ],
            ], 200),
            'example-project.supabase.co/auth/v1/logout' => Http::response([], 204),
            'example-project.supabase.co/auth/v1/token*' => Http::response([
                'access_token' => 'supabase-jwt-login',
                'refresh_token' => 'supabase-refresh-token',
                'user' => [
                    'id' => 'user-uuid-1',
                    'email' => 'swiftie@example.com',
                    'user_metadata' => ['full_name' => 'Alison Swift'],
                ],
            ], 200),
        ]);

        $this->post(route('auth.register.submit'), [
            'full_name' => 'Alison Swift',
            'email' => 'swiftie@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertRedirect(route('registrations.index'))
            ->assertSessionHas('supabase_access_token', 'supabase-jwt-signup');

        $this->post(route('auth.logout'))
            ->assertRedirect(route('home'))
            ->assertSessionMissing('supabase_access_token');

        $this->post(route('auth.login.submit'), [
            'email' => 'swiftie@example.com',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('registrations.index'))
            ->assertSessionHas('supabase_access_token', 'supabase-jwt-login');
    }

    public function test_unauthenticated_users_cannot_edit_update_or_delete_registrations(): void
    {
        $this->get(route('registrations.edit', 1))
            ->assertRedirect(route('auth.login'));

        $this->put(route('registrations.update', 1), [])
            ->assertRedirect(route('auth.login'));

        $this->delete(route('registrations.destroy', 1))
            ->assertRedirect(route('auth.login'));

        $this->putJson(route('api.registrations.update', 1), [])
            ->assertStatus(401);

        $this->deleteJson(route('api.registrations.destroy', 1))
            ->assertStatus(401);
    }

    public function test_web_and_api_crud_operations_interact_with_supabase_rest_api(): void
    {
        Mail::fake();
        Http::preventStrayRequests();

        Http::fake([
            'example-project.supabase.co/rest/v1/concert_registrations*' => function (Request $request) {
                if ($request->method() === 'POST') {
                    return Http::response([[
                        'id' => 42,
                        'full_name' => 'Cornelia Guest',
                        'email' => 'cornelia@example.com',
                        'phone' => '+628123456789',
                        'ticket_category' => 'golden-hour',
                        'ticket_quantity' => 2,
                        'unit_price' => 4250000,
                    ]], 201);
                }

                if ($request->method() === 'PATCH') {
                    return Http::response([[
                        'id' => 42,
                        'full_name' => 'Cornelia Updated',
                        'email' => 'cornelia@example.com',
                        'phone' => '+628123456789',
                        'ticket_category' => 'daylight',
                        'ticket_quantity' => 3,
                        'unit_price' => 1650000,
                    ]], 200);
                }

                if ($request->method() === 'DELETE') {
                    return Http::response([], 200);
                }

                return Http::response([[
                    'id' => 42,
                    'full_name' => 'Cornelia Guest',
                    'email' => 'cornelia@example.com',
                    'phone' => '+628123456789',
                    'ticket_category' => 'golden-hour',
                    'ticket_quantity' => 2,
                    'unit_price' => 4250000,
                ]], 200);
            },
        ]);

        // CREATE via Web Form
        $this->post(route('registrations.store'), [
            'full_name' => 'Cornelia Guest',
            'email' => 'cornelia@example.com',
            'phone' => '+62 812-3456-789',
            'ticket_category' => 'golden-hour',
            'ticket_quantity' => 2,
        ])->assertRedirect(route('registrations.confirmation'));

        Mail::assertSent(RegistrationEmail::class);

        $this->get(route('registrations.confirmation'))
            ->assertOk()
            ->assertSee('Cornelia Guest')
            ->assertSee('Rp 8.500.000');

        // READ ALL + Realtime script configuration
        $this->get(route('registrations.index', ['category' => 'golden-hour', 'sort' => 'newest']))
            ->assertOk()
            ->assertSee('Cornelia Guest')
            ->assertSee('realtime-registrations.js', false)
            ->assertSee('example-project.supabase.co', false);

        // READ ONE via JSON API
        $this->getJson(route('api.registrations.show', 42))
            ->assertOk()
            ->assertJsonPath('full_name', 'Cornelia Guest')
            ->assertJsonPath('total_price', 8500000);

        // UPDATE via Web (Authenticated)
        $this->withSession(['supabase_access_token' => 'valid-jwt'])
            ->put(route('registrations.update', 42), [
                'full_name' => 'Cornelia Updated',
                'email' => 'cornelia@example.com',
                'phone' => '+628123456789',
                'ticket_category' => 'daylight',
                'ticket_quantity' => 3,
            ])
            ->assertRedirect(route('registrations.index'));

        // DELETE via JSON API (Authenticated)
        $this->withSession(['supabase_access_token' => 'valid-jwt'])
            ->deleteJson(route('api.registrations.destroy', 42))
            ->assertNoContent();
    }
}
