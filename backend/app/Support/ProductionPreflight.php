<?php

namespace App\Support;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Pre-launch configuration audit. Each check yields a level:
 *  - fail: must be fixed before go-live (security or correctness risk)
 *  - warn: allowed, but should be a conscious decision
 *  - pass: configured correctly
 */
class ProductionPreflight
{
    /** @var list<array{level: string, check: string, message: string}> */
    private array $results = [];

    /** @return list<array{level: string, check: string, message: string}> */
    public function run(): array
    {
        $this->results = [];

        $this->environment();
        $this->urlsAndCors();
        $this->sessionAndCookies();
        $this->database();
        $this->drivers();
        $this->filesystem();

        return $this->results;
    }

    /** @param list<array{level: string, check: string, message: string}> $results */
    public static function failures(array $results): int
    {
        return count(array_filter($results, fn ($r) => $r['level'] === 'fail'));
    }

    private function environment(): void
    {
        $this->expect(app()->isProduction(), 'APP_ENV', 'is "production"', 'must be "production" (currently "'.app()->environment().'")');
        $this->expect(! config('app.debug'), 'APP_DEBUG', 'is false', 'must be false: debug mode leaks stack traces and configuration');
        $this->expect(filled(config('app.key')), 'APP_KEY', 'is set', 'is missing; run php artisan key:generate');
        $this->expect(config('logging.channels.daily.level') !== 'debug' && config('logging.channels.single.level') !== 'debug', 'LOG_LEVEL', 'is not "debug"', 'should not be "debug" in production', 'warn');
    }

    private function urlsAndCors(): void
    {
        $appUrl = (string) config('app.url');
        $this->expect($this->isPublicHttps($appUrl), 'APP_URL', 'is a public https URL', 'should be the public https URL of the API (currently "'.$appUrl.'")');

        $origins = (array) config('cors.allowed_origins');
        $bad = array_filter($origins, fn ($o) => $o === '*' || ! $this->isPublicHttps($o));
        $this->expect($origins !== [] && $bad === [], 'FRONTEND_URL / CORS', 'allows only public https origins', 'must list only public https frontend origins, never "*" or localhost');
        $this->expect(config('cors.supports_credentials') === true && ! in_array('*', $origins, true), 'CORS credentials', 'limited to explicit origins', 'credentials must never be combined with wildcard origins');

        $stateful = (array) config('sanctum.stateful');
        $local = array_filter($stateful, fn ($d) => preg_match('/^(localhost|127\.|::1)/', (string) $d) === 1);
        $this->expect($local === [], 'SANCTUM_STATEFUL_DOMAINS', 'contains no local hosts', 'must contain only the production frontend host (found: '.implode(', ', $local).')');
    }

    private function sessionAndCookies(): void
    {
        $this->expect(config('session.secure') === true, 'SESSION_SECURE_COOKIE', 'is true', 'must be true so the admin session cookie is never sent over HTTP');
        $this->expect(config('session.http_only') === true, 'SESSION_HTTP_ONLY', 'is true', 'must be true');
        $this->expect(in_array(strtolower((string) config('session.same_site')), ['lax', 'strict'], true), 'SESSION_SAME_SITE', 'is lax/strict', 'must be "lax" or "strict"');
        $this->expect(filled(config('session.domain')), 'SESSION_DOMAIN', 'is set', 'should be the shared parent domain (e.g. .example.com) so the frontend and API share the session cookie', 'warn');
        $this->expect((int) config('session.lifetime') <= 240, 'SESSION_LIFETIME', 'is 240 minutes or less', 'is long for an admin session');
    }

    private function database(): void
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $this->results[] = ['level' => 'fail', 'check' => 'Database', 'message' => 'connection failed'];

            return;
        }

        $this->results[] = ['level' => 'pass', 'check' => 'Database', 'message' => 'connection works'];

        $user = (string) config('database.connections.'.config('database.default').'.username');
        $password = (string) config('database.connections.'.config('database.default').'.password');
        $this->expect($user !== '' && strtolower($user) !== 'root', 'DB_USERNAME', 'is a dedicated (non-root) user', 'must be a dedicated least-privilege user, not root');
        $this->expect($password !== '', 'DB_PASSWORD', 'is set', 'must not be empty');

        $settings = SiteSetting::query()->first();
        $this->expect($settings !== null, 'Site settings', 'row exists', 'row is missing; run the baseline seeder');

        if ($settings) {
            $this->expect(! $settings->is_demo, 'Demo mode', 'is off', 'is still on: search engines are blocked and the site is marked as demo content', 'warn');
            $this->expect((bool) $settings->allow_indexing, 'Search indexing', 'is enabled', 'is disabled in settings; the site will not be indexed', 'warn');
        }

        $this->expect(User::query()->where('is_admin', true)->exists(), 'Admin account', 'at least one exists', 'none exists; run php artisan admin:create');
    }

    private function drivers(): void
    {
        $this->expect(in_array(config('session.driver'), ['file', 'database', 'redis', 'cookie'], true) && config('session.driver') !== 'array', 'SESSION_DRIVER', 'is persistent', 'must not be "array"');
        $this->expect(config('cache.default') !== 'array', 'CACHE_STORE', 'is persistent', 'must not be "array" (rate limits would reset every request)');
    }

    private function filesystem(): void
    {
        $this->expect(is_link(public_path('storage')) || is_dir(public_path('storage')), 'Storage link', 'exists', 'is missing; run php artisan storage:link');
        $this->expect(is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), 'Writable paths', 'storage and bootstrap/cache are writable', 'storage/ and bootstrap/cache must be writable');
    }

    private function expect(bool $ok, string $check, string $passMessage, string $failMessage, string $failLevel = 'fail'): void
    {
        $this->results[] = [
            'level' => $ok ? 'pass' : $failLevel,
            'check' => $check,
            'message' => $ok ? $passMessage : $failMessage,
        ];
    }

    private function isPublicHttps(string $url): bool
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https'
            && ! preg_match('/^(localhost|127\.|0\.0\.0\.0|\[?::1)/', (string) ($parts['host'] ?? 'localhost'));
    }
}
