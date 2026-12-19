<?php

namespace Tests\Feature\Quality;

use App\Models\User;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Public\PublicApiTestCase;

/** Phase 11: browser hardening, CORS, error hygiene and hostile-input behaviour. */
class SecurityHardeningTest extends PublicApiTestCase
{
    public function test_api_responses_carry_hardening_headers(): void
    {
        foreach (['/api/health', '/api/settings', '/api/does-not-exist', '/api/admin/me'] as $path) {
            $r = $this->getJson($path);
            $r->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'no-referrer')
                ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
            $this->assertStringContainsString('camera=()', $r->headers->get('Permissions-Policy'), $path);
        }
    }

    public function test_hardening_headers_also_cover_non_api_and_error_responses(): void
    {
        $r = $this->get('/');
        $r->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringNotContainsString('Laravel', (string) $r->getContent(), 'the default welcome page must be gone');
    }

    public function test_hsts_only_on_https_in_production(): void
    {
        $this->getJson('/api/health')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';
        $this->getJson('http://localhost/api/health')->assertHeaderMissing('Strict-Transport-Security');
        $this->getJson('https://localhost/api/health')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_forwarded_headers_are_trusted_only_from_configured_proxies(): void
    {
        $_ENV['TRUSTED_PROXIES'] = '10.0.0.1';
        $this->refreshApplication();
        $this->app['env'] = 'production';

        $forwarded = ['HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_FOR' => '203.0.113.9'];

        // From the configured proxy: HTTPS is recognised, so HSTS is sent.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'] + $forwarded)->getJson('http://localhost/api/health')
            ->assertHeader('Strict-Transport-Security');

        // (Explicit http:// URLs: the test client would otherwise reuse the previous request's scheme.)
        // From anyone else the forwarded headers are ignored (cannot spoof scheme or client IP).
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'] + $forwarded)->getJson('http://localhost/api/health')
            ->assertHeaderMissing('Strict-Transport-Security');

        unset($_ENV['TRUSTED_PROXIES']);
    }

    public function test_cors_allows_only_the_configured_frontend_origin(): void
    {
        $allowed = $this->getJson('/api/settings', ['Origin' => 'http://localhost:3000']);
        $allowed->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');

        foreach (['https://evil.example', 'http://localhost:3001', 'null', 'http://localhost:3000.evil.example'] as $origin) {
            // With a single configured origin the library always answers with that origin; a
            // browser then refuses the response because it differs from the caller's origin.
            $this->assertSame(
                'http://localhost:3000',
                $this->getJson('/api/settings', ['Origin' => $origin])->headers->get('Access-Control-Allow-Origin'),
                "origin $origin must never be reflected"
            );
        }
    }

    public function test_cors_preflight_is_limited_to_known_origin_methods_and_headers(): void
    {
        $ok = $this->call('OPTIONS', '/api/inquiries', [], [], [], $this->transformHeadersToServerVars([
            'Origin' => 'http://localhost:3000',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type',
        ]));
        $ok->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        $evil = $this->call('OPTIONS', '/api/inquiries', [], [], [], $this->transformHeadersToServerVars([
            'Origin' => 'https://evil.example',
            'Access-Control-Request-Method' => 'POST',
        ]));
        $this->assertNotSame('https://evil.example', $evil->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $evil->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_unhandled_errors_never_leak_internals_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/_boom', fn () => throw new \RuntimeException('secret-db-password in /var/www/app'));

        $r = $this->getJson('/api/_boom');
        $r->assertStatus(500);
        $body = (string) $r->getContent();
        foreach (['secret-db-password', '/var/www', 'RuntimeException', 'trace', 'vendor'] as $leak) {
            $this->assertStringNotContainsString($leak, $body);
        }
    }

    public function test_admin_rejections_are_private_and_unindexed_too(): void
    {
        $assertPrivate = function ($response, string $what) {
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'), "$what: Cache-Control");
            $this->assertStringContainsString('noindex', (string) $response->headers->get('X-Robots-Tag'), "$what: X-Robots-Tag");
        };

        $assertPrivate($this->getJson('/api/admin/me')->assertUnauthorized(), 'anonymous 401');
        $assertPrivate($this->getJson('/api/admin/inquiries')->assertUnauthorized(), 'anonymous list 401');
        $assertPrivate($this->postJson('/api/admin/login', [])->assertUnprocessable(), 'login 422');

        $this->actingAs(User::factory()->create(), 'sanctum');
        $assertPrivate($this->getJson('/api/admin/me')->assertForbidden(), 'non-admin 403');
    }

    public function test_admin_throttle_responses_are_private_too(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/admin/login', ['email' => "u$i@example.com", 'password' => 'wrong-password']);
        }
        $r = $this->postJson('/api/admin/login', ['email' => 'again@example.com', 'password' => 'wrong-password'])->assertStatus(429);
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
    }

    public function test_hostile_query_strings_never_cause_server_errors(): void
    {
        $this->category(['slug' => 'gst']);
        $queries = [
            '/api/services?q=%27%20OR%201%3D1--',
            '/api/services?q=%25%5F',
            '/api/services?q[]=a',
            '/api/services?q[a]=b',
            '/api/services?page=-1',
            '/api/services?page=99999999999999999999',
            '/api/services?per_page[]=1',
            '/api/services?category[]=x',
            '/api/services?category=%00',
            '/api/services?sort=;drop+table+users',
            '/api/blogs?page[]=1',
            '/api/faqs?category=%25',
            '/api/faqs?category[]=a',
            '/api/redirects?path[]=a',
            '/api/redirects?path[a]=b',
            '/api/redirects?path=//evil.example',
            '/api/redirects?path=https://evil.example',
            '/api/redirects?path=/a%00b',
            '/api/sitemap?page[]=1',
            '/api/blogs/%00',
            '/api/legal-pages/..%2f..%2fetc%2fpasswd',
            '/api/categories/%27%20OR%201=1',
        ];

        foreach ($queries as $uri) {
            $status = $this->getJson($uri)->getStatusCode();
            $this->assertContains($status, [200, 404, 422], "$uri returned $status");
        }
    }

    public function test_malformed_and_hostile_inquiry_bodies_are_rejected_cleanly(): void
    {
        config(['prachaar.inquiries.per_minute' => 1000, 'prachaar.inquiries.per_hour' => 1000]);

        // Wrong shapes for every field (arrays, objects, numbers, booleans, nulls).
        $fields = ['submission_token', 'type', 'full_name', 'mobile', 'email', 'service_id', 'city', 'message',
            'source_path', 'consent', 'privacy_policy_version', 'website'];
        foreach ($fields as $field) {
            foreach ([['x'], ['a' => 'b'], 12345, true, null] as $bad) {
                $status = $this->postJson('/api/inquiries', [$field => $bad])->getStatusCode();
                $this->assertContains($status, [422, 429], "$field=".json_encode($bad)." returned $status");
            }
        }

        $this->call('POST', '/api/inquiries', [], [], [], $this->transformHeadersToServerVars(['Content-Type' => 'application/json', 'Accept' => 'application/json']), '{not json')
            ->assertStatus(422);
        $this->post('/api/inquiries', ['full_name' => 'x'], ['Accept' => 'application/json'])->assertStatus(415);
        $this->postJson('/api/inquiries', ['submission_token' => 'x', 'is_admin' => true, 'status' => 'completed'])
            ->assertStatus(422)->assertJsonValidationErrors(['is_admin', 'status']);
    }

    public function test_public_json_is_free_of_secrets_and_internal_fields(): void
    {
        $service = $this->service();
        $payloads = [
            $this->getJson('/api/settings')->getContent(),
            $this->getJson('/api/services')->getContent(),
            $this->getJson('/api/categories')->getContent(),
            $this->getJson('/api/faqs')->getContent(),
        ];
        $this->assertNotNull($service->id);

        foreach ($payloads as $body) {
            foreach (['password', 'remember_token', 'APP_KEY', 'submission_token', 'created_by', 'is_admin'] as $needle) {
                $this->assertStringNotContainsString($needle, $body);
            }
        }
    }

    public function test_every_route_is_cacheable_by_route_cache(): void
    {
        $closures = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $r) => $r->getActionName() === 'Closure')
            ->map(fn (LaravelRoute $r) => $r->uri())
            // Exempt: this test's own probe route and framework-provided routes (route:cache handles those).
            ->reject(fn (string $uri) => in_array($uri, ['api/_boom', 'up', 'storage/{path}'], true))
            ->values()->all();

        $this->assertSame([], $closures, 'Closure routes break `php artisan route:cache` in production.');
    }

    public function test_no_registration_or_password_reset_routes_exist(): void
    {
        foreach (['register', 'login', 'forgot-password', 'reset-password', 'api/register', 'api/admin/register', 'api/admin/forgot-password', 'api/user'] as $uri) {
            $this->get('/'.$uri)->assertNotFound();
            $this->postJson('/'.$uri)->assertStatus(404);
        }
    }
}
