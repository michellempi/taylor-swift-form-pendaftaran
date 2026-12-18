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

    public function test_admin_can_sign_up_login_and_logout_via_supabase_auth(): void
    {
        Http::preventStrayRequests();

        Http::fake([
            'example-project.supabase.co/auth/v1/signup' => Http::response([
                'access_token' => 'supabase-jwt-signup',
                'user' => [
                    'id' => 'user-uuid-1',
                    'email' => 'admin@example.com',
                    'user_metadata' => ['full_name' => 'Alison Admin'],
                ],
            ], 200),
            'example-project.supabase.co/auth/v1/logout' => Http::response([], 204),
            'example-project.supabase.co/auth/v1/token*' => Http::response([
                'access_token' => 'supabase-jwt-login',
                'refresh_token' => 'supabase-refresh-token',
                'user' => [
                    'id' => 'user-uuid-1',
                    'email' => 'admin@example.com',
                    'user_metadata' => ['full_name' => 'Alison Admin'],
                ],
            ], 200),
        ]);

        $this->post(route('auth.register.submit'), [
            'full_name' => 'Alison Admin',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHas('supabase_access_token', 'supabase-jwt-signup');

        $this->post(route('auth.logout'))
            ->assertRedirect(route('auth.login'))
            ->assertSessionMissing('supabase_access_token');

        $this->post(route('auth.login.submit'), [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHas('supabase_access_token', 'supabase-jwt-login');
    }

    public function test_unauthenticated_visitors_cannot_access_admin_pages_or_admin_apis(): void
    {
        $this->get(route('admin.registrations.index'))
            ->assertRedirect(route('auth.login'));

        $this->get(route('admin.registrations.create'))
            ->assertRedirect(route('auth.login'));

        $this->get(route('admin.registrations.show', 1))
            ->assertRedirect(route('auth.login'));

        $this->get(route('admin.registrations.edit', 1))
            ->assertRedirect(route('auth.login'));

        $this->put(route('admin.registrations.update', 1), [])
            ->assertRedirect(route('auth.login'));

        $this->delete(route('admin.registrations.destroy', 1))
            ->assertRedirect(route('auth.login'));

        $this->getJson(route('api.registrations.index'))
            ->assertStatus(401);

        $this->putJson(route('api.registrations.update', 1), [])
            ->assertStatus(401);

        $this->deleteJson(route('api.registrations.destroy', 1))
            ->assertStatus(401);
    }

    public function test_public_user_flow_and_authenticated_admin_crud_work_separately(): void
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

        // 1. Public User Page is clean (no admin table/menus mixed into main nav)
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Manajemen Tiket')
            ->assertDontSee('View Live Registrations');

        // 2. Public User Ticket Registration (Create)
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

        // 3. Authenticated Admin Portal: Dashboard + Stats + Realtime JS
        $adminSession = [
            'supabase_access_token' => 'valid-admin-jwt',
            'supabase_user' => ['email' => 'admin@example.com', 'full_name' => 'Alison Admin'],
        ];

        $this->withSession($adminSession)
            ->get(route('admin.registrations.index', ['category' => 'golden-hour', 'sort' => 'newest']))
            ->assertOk()
            ->assertSee('ADMIN PORTAL')
            ->assertSee('Manajemen Tiket')
            ->assertSee('Cornelia Guest')
            ->assertSee('realtime-registrations.js', false)
            ->assertSee('example-project.supabase.co', false);

        // 4. Admin Create
        $this->withSession($adminSession)
            ->post(route('admin.registrations.store'), [
                'full_name' => 'Manual Attendee',
                'email' => 'manual@example.com',
                'phone' => '08123456789',
                'ticket_category' => 'lavender-haze',
                'ticket_quantity' => 1,
            ])
            ->assertRedirect(route('admin.registrations.index'));

        // 5. Admin Read One via JSON API
        $this->withSession($adminSession)
            ->getJson(route('api.registrations.show', 42))
            ->assertOk()
            ->assertJsonPath('full_name', 'Cornelia Guest')
            ->assertJsonPath('total_price', 8500000);

        // 6. Admin Update
        $this->withSession($adminSession)
            ->put(route('admin.registrations.update', 42), [
                'full_name' => 'Cornelia Updated',
                'email' => 'cornelia@example.com',
                'phone' => '+628123456789',
                'ticket_category' => 'daylight',
                'ticket_quantity' => 3,
            ])
            ->assertRedirect(route('admin.registrations.index'));

        // 7. Admin Delete via JSON API
        $this->withSession($adminSession)
            ->deleteJson(route('api.registrations.destroy', 42))
            ->assertNoContent();
    }

    public function test_registration_still_succeeds_and_redirects_when_smtp_server_rejects_mail(): void
    {
        Http::preventStrayRequests();

        Http::fake([
            'example-project.supabase.co/rest/v1/concert_registrations*' => Http::response([[
                'id' => 77,
                'full_name' => 'Resilient Fan',
                'email' => 'resilient@example.com',
                'phone' => '+628123456789',
                'ticket_category' => 'lavender-haze',
                'ticket_quantity' => 1,
                'unit_price' => 2750000,
            ]], 201),
        ]);

        Mail::shouldReceive('send')
            ->once()
            ->andThrow(new \RuntimeException('550 5.3.2 Sending emails from this account has been disabled.'));

        $this->post(route('registrations.store'), [
            'full_name' => 'Resilient Fan',
            'email' => 'resilient@example.com',
            'phone' => '08123456789',
            'ticket_category' => 'lavender-haze',
            'ticket_quantity' => 1,
        ])->assertRedirect(route('registrations.confirmation'));
    }
}
