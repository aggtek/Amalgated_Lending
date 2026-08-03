<?php

namespace App\Console\Commands;

use App\Support\AuthRateLimiter;
use Illuminate\Console\Command;

class ClearAuthThrottle extends Command
{
    protected $signature = 'auth:clear-throttle
                            {username? : Username or email to unlock}
                            {--ip= : Client IP (required with username; omit to clear legacy IP-only buckets)}';

    protected $description = 'Clear login rate-limit lockouts for troubleshooting';

    public function handle(): int
    {
        $username = $this->argument('username');
        $ip = $this->option('ip');

        if ($username !== null && $username !== '') {
            if (! $ip) {
                $this->error('Provide --ip= when clearing a specific username (e.g. --ip=127.0.0.1).');

                return self::FAILURE;
            }
            AuthRateLimiter::clearByCredentials((string) $username, (string) $ip);
            $this->info("Cleared auth throttles for [{$username}] @ {$ip}.");

            return self::SUCCESS;
        }

        if ($ip) {
            foreach (['auth-admin-login', 'auth-login', 'auth-otp-verify', 'auth-password-reset', 'auth-register'] as $name) {
                \Illuminate\Support\Facades\RateLimiter::clear(md5($name.$ip));
                \Illuminate\Support\Facades\RateLimiter::clear(md5($name.'unknown|'.$ip));
            }
            $this->info("Cleared legacy IP-only auth throttles for {$ip}.");
            $this->warn('Per-username locks require: php artisan auth:clear-throttle user@example.com --ip='.$ip);

            return self::SUCCESS;
        }

        $this->line('Usage:');
        $this->line('  php artisan auth:clear-throttle admin --ip=127.0.0.1');
        $this->line('  php artisan auth:clear-throttle --ip=203.0.113.10');

        return self::FAILURE;
    }
}
