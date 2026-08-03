<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AuthRateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminLoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear(md5('auth-admin-loginadmin|127.0.0.1'));
        RateLimiter::clear(md5('auth-admin-loginother|127.0.0.1'));
        RateLimiter::clear(md5('auth-admin-login127.0.0.1'));
    }

    public function test_wrong_password_increments_once_per_request(): void
    {
        $user = User::factory()->create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('correct-password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/v1/admin/login', [
                'username' => 'admin',
                'password' => 'wrong',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'correct-password',
        ])->assertOk();
    }

    public function test_different_usernames_do_not_share_lockout(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $other = User::factory()->create([
            'username' => 'otheradmin',
            'email' => 'other@example.com',
            'password' => Hash::make('secret'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/admin/login', [
                'username' => 'admin',
                'password' => 'bad',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'secret',
        ])->assertStatus(429);

        $this->postJson('/api/v1/admin/login', [
            'username' => 'otheradmin',
            'password' => 'secret',
        ])->assertOk();
    }

    public function test_successful_login_clears_throttle(): void
    {
        $user = User::factory()->create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/admin/login', [
                'username' => 'admin',
                'password' => 'bad',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'secret',
        ])->assertOk();

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'secret',
        ])->assertOk();
    }

    public function test_clear_throttle_command_clears_lockout(): void
    {
        $user = User::factory()->create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/admin/login', [
                'username' => 'admin',
                'password' => 'bad',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'secret',
        ])->assertStatus(429);

        AuthRateLimiter::clearByCredentials('admin', '127.0.0.1');

        $this->postJson('/api/v1/admin/login', [
            'username' => 'admin',
            'password' => 'secret',
        ])->assertOk();
    }
}
