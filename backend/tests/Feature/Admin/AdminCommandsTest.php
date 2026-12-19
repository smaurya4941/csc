<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_create_provisions_a_hashed_admin(): void
    {
        $this->artisan('admin:create', ['email' => 'Boss@Example.test', '--name' => 'The Boss'])
            ->expectsQuestion('Password (min 12 characters, mixed case, with a number)', 'Sturdy-Pass-2026')
            ->expectsQuestion('Confirm password', 'Sturdy-Pass-2026')
            ->expectsOutputToContain('Admin account created')
            ->assertSuccessful();

        $user = User::query()->where('email', 'boss@example.test')->sole();
        $this->assertTrue($user->isAdmin());
        $this->assertSame('The Boss', $user->name);
        $this->assertNotSame('Sturdy-Pass-2026', $user->password);
        $this->assertTrue(password_verify('Sturdy-Pass-2026', $user->password));
    }

    public function test_weak_or_mismatched_passwords_create_nothing(): void
    {
        $this->artisan('admin:create', ['email' => 'a@example.test', '--name' => 'A'])
            ->expectsQuestion('Password (min 12 characters, mixed case, with a number)', 'short')
            ->assertFailed();

        $this->artisan('admin:create', ['email' => 'a@example.test', '--name' => 'A'])
            ->expectsQuestion('Password (min 12 characters, mixed case, with a number)', 'Sturdy-Pass-2026')
            ->expectsQuestion('Confirm password', 'Different-Pass-2026')
            ->expectsOutputToContain('do not match')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_passwords_cannot_be_passed_as_arguments_and_existing_users_are_not_overwritten(): void
    {
        $existing = User::factory()->create(['email' => 'taken@example.test']);

        $this->artisan('admin:create', ['email' => 'taken@example.test', '--name' => 'X'])->expectsOutputToContain('already exists')->assertFailed();
        $this->assertFalse($existing->fresh()->isAdmin());
        $this->assertArrayNotHasKey('password', $this->app->make(Kernel::class)->all()['admin:create']->getDefinition()->getOptions());
        $this->artisan('admin:create', ['email' => 'not-an-email'])->assertFailed();
    }

    public function test_revoke_and_reset_password(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'adm@example.test']);
        $customer = User::factory()->create(['email' => 'cust@example.test']);

        $this->artisan('admin:reset-password', ['email' => 'adm@example.test'])
            ->expectsQuestion('New password', 'Another-Pass-2026')
            ->expectsQuestion('Confirm new password', 'Another-Pass-2026')
            ->assertSuccessful();
        $this->assertTrue(password_verify('Another-Pass-2026', $admin->fresh()->password));

        $this->artisan('admin:reset-password', ['email' => 'cust@example.test'])->assertFailed();
        $this->artisan('admin:revoke', ['email' => 'cust@example.test'])->assertFailed();

        $this->artisan('admin:revoke', ['email' => 'adm@example.test'])->assertSuccessful();
        $this->assertFalse($admin->fresh()->isAdmin());
        $this->assertSame(2, User::query()->count(), 'rows are kept for authorship history');
        $this->assertFalse($customer->fresh()->isAdmin());
    }

    public function test_the_database_seeder_creates_no_users(): void
    {
        $this->seed();

        $this->assertSame(0, User::query()->count());
    }
}
