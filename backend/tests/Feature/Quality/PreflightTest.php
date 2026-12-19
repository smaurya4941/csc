<?php

namespace Tests\Feature\Quality;

use App\Models\SiteSetting;
use App\Models\User;
use App\Support\ProductionPreflight;
use Database\Seeders\BaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreflightTest extends TestCase
{
    use RefreshDatabase;

    /** Settings that describe a correctly configured production API. */
    private function productionConfig(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.url' => 'https://api.prachaar.example',
            'cors.allowed_origins' => ['https://www.prachaar.example'],
            'sanctum.stateful' => ['www.prachaar.example'],
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'session.domain' => '.prachaar.example',
            'session.lifetime' => 120,
            'session.driver' => 'file',
            'cache.default' => 'file',
            'logging.channels.daily.level' => 'warning',
            'logging.channels.single.level' => 'warning',
            $this->dbKey('username') => 'prachaar_app',
            $this->dbKey('password') => 'not-empty',
        ]);
    }

    /** Config key of the default connection's credential, whichever driver the suite runs on. */
    private function dbKey(string $field): string
    {
        return 'database.connections.'.config('database.default').'.'.$field;
    }

    /** @return array<string, string> check => level */
    private function levels(): array
    {
        $out = [];
        foreach ((new ProductionPreflight)->run() as $r) {
            $out[$r['check']] = $r['level'];
        }

        return $out;
    }

    public function test_a_correct_production_setup_has_no_failures(): void
    {
        $this->seed(BaselineSeeder::class);
        User::factory()->admin()->create();
        $this->productionConfig();
        SiteSetting::query()->update(['is_demo' => false, 'allow_indexing' => true]);

        $levels = $this->levels();
        $failed = array_keys(array_filter($levels, fn ($l) => $l === 'fail'));

        // The storage symlink is environment-specific (created by `storage:link` on the server).
        $failed = array_values(array_diff($failed, ['Storage link']));
        $this->assertSame([], $failed);
        $this->assertSame('pass', $levels['Demo mode']);
        $this->assertSame('pass', $levels['Search indexing']);
    }

    public function test_the_local_development_setup_is_flagged(): void
    {
        $levels = $this->levels();

        foreach (['APP_ENV', 'APP_DEBUG', 'APP_URL', 'FRONTEND_URL / CORS', 'SANCTUM_STATEFUL_DOMAINS', 'SESSION_SECURE_COOKIE', 'Admin account'] as $check) {
            $this->assertSame('fail', $levels[$check], "$check should fail in the test/local setup");
        }
    }

    public function test_each_risky_setting_is_caught_individually(): void
    {
        $this->seed(BaselineSeeder::class);
        User::factory()->admin()->create();

        $cases = [
            'APP_DEBUG' => ['app.debug' => true],
            'APP_KEY' => ['app.key' => ''],
            'APP_URL' => ['app.url' => 'http://api.prachaar.example'],
            'FRONTEND_URL / CORS' => ['cors.allowed_origins' => ['*']],
            'SANCTUM_STATEFUL_DOMAINS' => ['sanctum.stateful' => ['www.prachaar.example', 'localhost:3000']],
            'SESSION_SECURE_COOKIE' => ['session.secure' => false],
            'SESSION_HTTP_ONLY' => ['session.http_only' => false],
            'SESSION_SAME_SITE' => ['session.same_site' => 'none'],
            'DB_USERNAME' => [$this->dbKey('username') => 'root'],
            'DB_PASSWORD' => [$this->dbKey('password') => ''],
            'SESSION_DRIVER' => ['session.driver' => 'array'],
            'CACHE_STORE' => ['cache.default' => 'array'],
        ];

        foreach ($cases as $check => $override) {
            $this->productionConfig();
            config($override);
            $this->assertSame('fail', $this->levels()[$check], "$check must fail for ".json_encode($override));
        }
    }

    public function test_command_exit_code_and_output_never_print_secrets(): void
    {
        config([$this->dbKey('password') => 'super-secret-password-123', 'app.key' => 'base64:SECRETKEYSECRETKEY']);

        $this->artisan('app:preflight')
            ->expectsOutputToContain('FAIL')
            ->doesntExpectOutputToContain('super-secret-password-123')
            ->doesntExpectOutputToContain('SECRETKEYSECRETKEY')
            ->assertFailed();
    }

    public function test_strict_mode_turns_warnings_into_failures(): void
    {
        $this->seed(BaselineSeeder::class);
        User::factory()->admin()->create();
        $this->productionConfig();
        config(['session.domain' => null]);

        // Storage link may or may not exist locally; make it irrelevant by creating it when absent.
        $link = public_path('storage');
        $created = false;
        if (! file_exists($link)) {
            @mkdir($link);
            $created = true;
        }

        try {
            $this->artisan('app:preflight')->assertSuccessful();
            $this->artisan('app:preflight --strict')->assertFailed();
        } finally {
            if ($created) {
                @rmdir($link);
            }
        }
    }
}
