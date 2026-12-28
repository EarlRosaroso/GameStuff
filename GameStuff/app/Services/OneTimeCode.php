<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Emailed 6-digit codes. Codes and limits belong to the account, so a new session or a new code resets nothing.
 */
class OneTimeCode
{
    private const TRIES = 5;       // codes sent and guesses made, each per window
    private const WINDOW = 900;    // 15 minutes
    private const LIFETIME = 600;  // 10 minutes

    public const FAILED = 'Invalid or expired verification code. After 5 wrong codes, wait 15 minutes and request a new one.';
    public const THROTTLED = 'Too many codes requested. Please try again in 15 minutes.';

    /**
     * Create a code that replaces the previous one. Null when too many were requested.
     */
    public static function issue(string $account): ?string
    {
        return self::locked($account, function () use ($account) {
            if (RateLimiter::hit("code-sent:{$account}", self::WINDOW) > self::TRIES) {
                return null;
            }

            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            Cache::put("code:{$account}", ['id' => Str::random(), 'code' => $code], self::LIFETIME);

            return $code;
        });
    }

    /**
     * Check a guess. A correct code works once.
     */
    public static function check(string $account, string $guess): bool
    {
        return self::locked($account, function () use ($account, $guess) {
            $stored = Cache::get("code:{$account}");
            $guesses = RateLimiter::hit("code-guess:{$account}", self::WINDOW);

            // Also count per code: one code can outlive the account's window
            if ($stored) {
                $guesses = max($guesses, RateLimiter::hit("code-guess:{$account}:{$stored['id']}", self::LIFETIME));
            }

            if (!$stored || $guesses > self::TRIES || !hash_equals($stored['code'], $guess)) {
                return false;
            }

            Cache::forget("code:{$account}");
            RateLimiter::clear("code-guess:{$account}");
            RateLimiter::clear("code-sent:{$account}");

            return true;
        });
    }

    // Simultaneous requests must not share one count or use a code twice
    public static function locked(string $account, callable $callback)
    {
        return Cache::lock("code-lock:{$account}", 5)->block(5, $callback);
    }
}
