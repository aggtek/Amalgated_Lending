<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Helpers for Laravel named auth rate limiters (ThrottleRequests middleware).
 */
class AuthRateLimiter
{
    /** Username/email + IP — avoids one office IP locking every admin. */
    public static function loginIdentifier(Request $request): string
    {
        $login = strtolower(trim((string) (
            $request->input('username')
            ?? $request->input('identifier')
            ?? $request->input('email')
            ?? ''
        )));

        if ($login === '') {
            $login = 'unknown';
        }

        return $login.'|'.$request->ip();
    }

    /** Build the hashed cache key ThrottleRequests uses for a named limiter. */
    public static function throttleKey(string $limiterName, Request $request): string
    {
        return md5($limiterName.self::loginIdentifier($request));
    }

    /** @deprecated Legacy IP-only key (pre username|ip fix). */
    public static function legacyIpThrottleKey(string $limiterName, Request $request): string
    {
        return md5($limiterName.$request->ip());
    }

    public static function shouldCountFailedAuthResponse(Response $response): bool
    {
        return in_array($response->getStatusCode(), [401, 403, 422], true);
    }

    public static function clear(Request $request, string $limiterName): void
    {
        RateLimiter::clear(self::throttleKey($limiterName, $request));
        RateLimiter::clear(self::legacyIpThrottleKey($limiterName, $request));
    }

    public static function clearForIdentifier(string $limiterName, string $loginIdentifier): void
    {
        RateLimiter::clear(md5($limiterName.$loginIdentifier));
    }

    /** Clear all auth-related limiters for this login attempt after success. */
    public static function clearAfterSuccessfulLogin(Request $request, bool $isAdmin = false): void
    {
        $limiters = $isAdmin
            ? ['auth-admin-login', 'auth-login', 'auth-otp-verify']
            : ['auth-login', 'auth-otp-verify'];

        foreach ($limiters as $name) {
            self::clear($request, $name);
        }
    }

    /** Ops helper: clear throttle for username + optional IP (defaults to 127.0.0.1). */
    public static function clearByCredentials(string $username, ?string $ip = null): void
    {
        $ip = $ip ?: '127.0.0.1';
        $login = strtolower(trim($username));
        if ($login === '') {
            $login = 'unknown';
        }
        $identifier = $login.'|'.$ip;

        foreach (['auth-admin-login', 'auth-login', 'auth-otp-verify', 'auth-password-reset', 'auth-register'] as $name) {
            self::clearForIdentifier($name, $identifier);
            RateLimiter::clear(md5($name.$ip));
        }
    }
}
