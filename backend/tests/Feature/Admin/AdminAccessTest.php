<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\BaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<array{string, string}> every management route (method, uri) */
    private function managementRoutes(): array
    {
        $skip = ['api/admin/login', 'api/admin/me', 'api/admin/logout', 'api/admin/password', 'api/admin/dashboard'];
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/admin/') || in_array($route->uri(), $skip, true)) {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes[] = [$method, '/'.preg_replace('/\{[a-z]+\}/', '1', $route->uri())];
            }
        }

        return $routes;
    }

    public function test_the_management_surface_is_registered(): void
    {
        $this->assertGreaterThanOrEqual(30, count($this->managementRoutes()));
    }

    public function test_every_management_route_rejects_anonymous_requests(): void
    {
        foreach ($this->managementRoutes() as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    public function test_every_management_route_rejects_non_admin_users(): void
    {
        $this->seed(BaselineSeeder::class);
        $this->actingAs(User::factory()->create(), 'sanctum');

        foreach ($this->managementRoutes() as [$method, $uri]) {
            $this->json($method, $uri)->assertForbidden();
        }
    }

    public function test_management_responses_are_private_and_never_cached(): void
    {
        $this->seed(BaselineSeeder::class);
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        $response = $this->getJson('/api/admin/categories')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('noindex', $response->headers->get('X-Robots-Tag'));
    }
}
