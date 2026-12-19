<?php

namespace Tests\Feature\Quality;

use App\Models\ServiceCategory;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Admin\AdminTestCase;

/** Phase 11: a logged-in admin session must not be usable for cross-site writes on ANY route. */
class AdminCsrfCoverageTest extends AdminTestCase
{
    public function test_every_state_changing_admin_route_rejects_requests_without_a_csrf_token(): void
    {
        $this->enforceCsrf();
        $admin = $this->admin();
        ServiceCategory::factory()->create();

        $this->browser('GET', '/sanctum/csrf-cookie')->assertNoContent();
        $this->browser('POST', '/api/admin/login', ['email' => $admin->email, 'password' => self::PASSWORD], $this->xsrfHeader())->assertOk();

        $mutating = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $r) => str_starts_with($r->uri(), 'api/admin/'))
            ->flatMap(fn (LaravelRoute $r) => collect($r->methods())
                ->reject(fn ($m) => in_array($m, ['GET', 'HEAD', 'OPTIONS'], true))
                ->map(fn ($m) => [$m, '/'.preg_replace('/\{[^}]+\}/', '1', $r->uri())]))
            ->unique(fn ($pair) => implode(' ', $pair))
            ->values();

        $this->assertGreaterThan(20, $mutating->count(), 'route discovery should find the admin write surface');

        $notRejected = [];
        foreach ($mutating as [$method, $uri]) {
            // Legal pages use string slugs, not numeric ids.
            $uri = str_replace('legal-pages/1', 'legal-pages/privacy-policy', $uri);
            $status = $this->browser($method, $uri, ['name' => 'x'])->getStatusCode();
            if ($status !== 419) {
                $notRejected[] = "$method $uri → $status";
            }
        }

        $this->assertSame([], $notRejected, implode("\n", $notRejected));

        // The session itself is still valid, so the 419s above are CSRF, not auth.
        $this->browser('GET', '/api/admin/me')->assertOk();
    }
}
