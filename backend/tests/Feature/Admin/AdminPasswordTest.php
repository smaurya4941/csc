<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Cache;

class AdminPasswordTest extends AdminTestCase
{
    private function change(array $overrides = [], bool $fresh = true)
    {
        if ($fresh) {
            Cache::flush(); // keep the password throttle out of the way unless under test
        }

        return $this->browser('PATCH', '/api/admin/password', $overrides + [
            'current_password' => self::PASSWORD,
            'password' => 'Brand-New-Pass-42',
            'password_confirmation' => 'Brand-New-Pass-42',
        ]);
    }

    public function test_password_change_succeeds_and_keeps_the_current_session(): void
    {
        $admin = $this->admin();
        $this->login($admin);
        $before = $this->jar[config('session.cookie')];

        $this->change()->assertOk()->assertExactJson(['message' => 'Your password has been changed.']);

        $this->assertNotSame($before, $this->jar[config('session.cookie')], 'session id rotates');
        $this->browser('GET', '/api/admin/me')->assertOk();
        $this->assertTrue(password_verify('Brand-New-Pass-42', $admin->fresh()->password));
        $this->assertStringStartsWith('$2y$', $admin->fresh()->password, 'stored hashed');
    }

    public function test_the_old_password_stops_working_and_the_new_one_works(): void
    {
        $admin = $this->admin();
        $this->login($admin);
        $this->change()->assertOk();
        $this->browser('POST', '/api/admin/logout')->assertNoContent();

        $this->login($admin, self::PASSWORD)->assertStatus(401);
        $this->login($admin, 'Brand-New-Pass-42')->assertOk();
    }

    public function test_other_sessions_are_ended_by_a_password_change(): void
    {
        $admin = $this->admin();
        $this->login($admin);
        $mine = $this->jar;

        $this->jar = [];
        $this->login($admin);
        $other = $this->jar;

        $this->jar = $mine;
        $this->change()->assertOk();

        $this->jar = $other;
        $this->browser('GET', '/api/admin/me')->assertStatus(401);
    }

    public function test_validation_rules(): void
    {
        $this->login();

        $this->change(['current_password' => 'not-my-password-1'])->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->change(['password_confirmation' => 'Different-Pass-42'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->change(['password' => 'Sh0rt-Pw', 'password_confirmation' => 'Sh0rt-Pw'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->change(['password' => 'alllowercase1234', 'password_confirmation' => 'alllowercase1234'])->assertStatus(422);
        $this->change(['password' => 'NoDigitsHereAtAll', 'password_confirmation' => 'NoDigitsHereAtAll'])->assertStatus(422);
        $this->change(['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->change(['password' => ['x'], 'password_confirmation' => ['x']])->assertStatus(422);
        $this->browser('PATCH', '/api/admin/password', [])->assertStatus(422);
    }

    public function test_errors_do_not_echo_passwords(): void
    {
        $this->login();

        $body = $this->change(['current_password' => 'Leaky-Secret-123'])->assertStatus(422)->getContent();

        $this->assertStringNotContainsString('Leaky-Secret-123', $body);
        $this->assertStringNotContainsString('Brand-New-Pass-42', $body);
    }

    public function test_password_attempts_are_throttled(): void
    {
        $this->login();

        for ($i = 0; $i < 5; $i++) {
            $this->change(['current_password' => 'not-my-password-1'], false)->assertStatus(422);
        }

        $this->change(['current_password' => 'not-my-password-1'], false)->assertStatus(429)->assertHeader('Retry-After');
    }
}
