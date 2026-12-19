<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

class AdminAuthTest extends AdminTestCase
{
    public function test_an_admin_can_log_in_and_use_the_session(): void
    {
        $admin = $this->admin(['name' => 'Asha Admin', 'email' => 'asha@example.test']);

        $this->login($admin)->assertOk()->assertExactJson(['data' => ['id' => $admin->id, 'name' => 'Asha Admin', 'email' => 'asha@example.test']]);

        $this->browser('GET', '/api/admin/me')->assertOk()->assertJsonPath('data.email', 'asha@example.test');
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $admin = $this->admin();
        $this->browser('GET', '/sanctum/csrf-cookie')->assertNoContent();
        $before = $this->jar[config('session.cookie')];

        $this->login($admin)->assertOk();

        $this->assertNotSame($before, $this->jar[config('session.cookie')]);
    }

    public function test_bad_credentials_unknown_users_and_non_admins_get_the_same_generic_401(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['password' => self::PASSWORD]);

        $responses = [
            $this->login($admin, 'wrong-password-123'),
            $this->browser('POST', '/api/admin/login', ['email' => 'nobody@example.test', 'password' => self::PASSWORD]),
            $this->login($customer),
        ];

        foreach ($responses as $response) {
            $response->assertStatus(401)->assertExactJson(['message' => 'Invalid email or password.']);
        }
        $this->browser('GET', '/api/admin/me')->assertStatus(401);
    }

    public function test_login_validates_input_and_rejects_non_string_values(): void
    {
        $this->browser('POST', '/api/admin/login', [])->assertStatus(422)->assertJsonValidationErrors(['email', 'password']);
        $this->browser('POST', '/api/admin/login', ['email' => ['a'], 'password' => ['b']])->assertStatus(422);
        $this->browser('POST', '/api/admin/login', ['email' => 'not-an-email', 'password' => 'x'])->assertStatus(422);
    }

    public function test_login_needs_a_first_party_browser_session(): void
    {
        $admin = $this->admin();

        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => self::PASSWORD])->assertStatus(419);
    }

    public function test_login_is_throttled_per_email_and_ip(): void
    {
        RateLimiter::clear('x');
        $admin = $this->admin();

        for ($i = 0; $i < 5; $i++) {
            $this->login($admin, 'wrong-password-123')->assertStatus(401);
        }

        // The sixth attempt is blocked, even with the right password.
        $this->login($admin)->assertStatus(429)->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Too many login attempts. Please try again shortly.');
        // Another email is still within the per-IP budget.
        $this->browser('POST', '/api/admin/login', ['email' => 'other@example.test', 'password' => 'x'])->assertStatus(401);
    }

    public function test_login_is_throttled_per_ip_across_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->browser('POST', '/api/admin/login', ['email' => "u{$i}@example.test", 'password' => 'x'])->assertStatus(401);
        }

        $this->browser('POST', '/api/admin/login', ['email' => 'u99@example.test', 'password' => 'x'])->assertStatus(429);
    }

    public function test_logout_ends_the_session(): void
    {
        $this->login()->assertOk();

        $this->browser('POST', '/api/admin/logout')->assertNoContent();
        $this->browser('GET', '/api/admin/me')->assertStatus(401);
    }

    public function test_unauthenticated_requests_are_rejected_everywhere(): void
    {
        foreach ([['GET', '/api/admin/me'], ['GET', '/api/admin/dashboard'], ['POST', '/api/admin/logout'], ['PATCH', '/api/admin/password']] as [$method, $uri]) {
            $this->browser($method, $uri)->assertStatus(401);
            $this->json($method, $uri)->assertStatus(401);
        }
    }

    public function test_authenticated_non_admins_are_forbidden_and_revocation_is_immediate(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer, 'web')->getJson('/api/admin/me')->assertStatus(403);
        $this->actingAs($customer, 'web')->getJson('/api/admin/dashboard')->assertStatus(403);

        $admin = $this->admin();
        $this->login($admin)->assertOk();
        $this->browser('GET', '/api/admin/dashboard')->assertOk();

        $admin->forceFill(['is_admin' => false])->save();
        $this->browser('GET', '/api/admin/dashboard')->assertStatus(403);
    }

    public function test_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::query()->create(['name' => 'X', 'email' => 'x@example.test', 'password' => self::PASSWORD, 'is_admin' => true]);

        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_no_registration_or_password_reset_routes_exist(): void
    {
        foreach (['/api/register', '/api/admin/register', '/api/forgot-password', '/api/admin/forgot-password', '/api/reset-password', '/register', '/login', '/forgot-password'] as $uri) {
            $this->postJson($uri)->assertStatus(in_array($uri, ['/register', '/login', '/forgot-password'], true) ? 404 : 404);
        }
    }

    public function test_admin_responses_are_private_and_never_leak_secrets(): void
    {
        $response = $this->login()->assertOk();

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('noindex', $response->headers->get('X-Robots-Tag'));
        $this->assertStringNotContainsString('password', strtolower($response->getContent()));
        $this->assertStringContainsString('no-store', $this->browser('GET', '/api/admin/me')->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $this->browser('GET', '/api/admin/dashboard')->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $this->browser('POST', '/api/admin/login', [])->headers->get('Cache-Control'));
    }

    public function test_session_cookie_is_http_only_and_lax(): void
    {
        $this->browser('GET', '/sanctum/csrf-cookie');
        $response = $this->login()->assertOk();

        $session = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === config('session.cookie'));
        $this->assertTrue($session->isHttpOnly());
        $this->assertSame('lax', $session->getSameSite());
    }

    public function test_csrf_is_enforced_for_authenticated_mutations(): void
    {
        $this->enforceCsrf();
        $admin = $this->admin();

        $this->browser('GET', '/sanctum/csrf-cookie')->assertNoContent();
        $this->assertNotEmpty($this->jar['XSRF-TOKEN']);

        // Without the header the login itself is refused (419).
        $this->browser('POST', '/api/admin/login', ['email' => $admin->email, 'password' => self::PASSWORD])->assertStatus(419);
        $this->browser('POST', '/api/admin/login', ['email' => $admin->email, 'password' => self::PASSWORD], $this->xsrfHeader())->assertOk();

        $this->browser('POST', '/api/admin/logout')->assertStatus(419);
        $this->browser('PATCH', '/api/admin/password', [])->assertStatus(419);
        $this->browser('GET', '/api/admin/me')->assertOk();

        $this->browser('POST', '/api/admin/logout', [], $this->xsrfHeader())->assertNoContent();
    }
}
