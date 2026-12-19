<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Support\EnforcingCsrf;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    public const PASSWORD = 'Correct-Horse-9';

    /** Cookies (name => encrypted value) carried between requests, like a browser. */
    protected array $jar = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost:3000']]);
    }

    /** Make CSRF validation behave as in production. */
    protected function enforceCsrf(): void
    {
        config(['sanctum.middleware.validate_csrf_token' => EnforcingCsrf::class]);
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create(['password' => self::PASSWORD] + $attributes);
    }

    /** A first-party browser request: frontend origin, JSON, current cookies. */
    protected function browser(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        // A real server boots fresh per request; drop guards cached by earlier calls.
        $this->app['auth']->forgetGuards();

        $response = $this->withHeaders([
            'Origin' => 'http://localhost:3000',
            'Referer' => 'http://localhost:3000/admin',
        ] + $headers)->withUnencryptedCookies([])->call(
            $method, $uri, [], $this->jar, [], $this->headersToServer([
                'Origin' => 'http://localhost:3000', 'Referer' => 'http://localhost:3000/admin',
                'Accept' => 'application/json', 'Content-Type' => 'application/json',
            ] + $headers), $data === [] ? null : json_encode($data),
        );

        /** @var Cookie $cookie */
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->isCleared()) {
                unset($this->jar[$cookie->getName()]);
            } else {
                $this->jar[$cookie->getName()] = $cookie->getValue();
            }
        }

        return $response;
    }

    private function headersToServer(array $headers): array
    {
        $server = [];
        foreach ($headers as $name => $value) {
            $key = strtoupper(str_replace('-', '_', $name));
            $server[in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) ? $key : 'HTTP_'.$key] = $value;
        }

        return $server;
    }

    protected function login(?User $user = null, string $password = self::PASSWORD): TestResponse
    {
        $user ??= $this->admin();

        return $this->browser('POST', '/api/admin/login', ['email' => $user->email, 'password' => $password]);
    }

    protected function xsrfHeader(): array
    {
        return ['X-XSRF-TOKEN' => $this->jar['XSRF-TOKEN'] ?? ''];
    }
}
