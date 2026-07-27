<?php

declare(strict_types=1);

final class RateLimiter
{
    public static function tooManyAttempts(string $key, int $maximum = 5, int $seconds = 600): bool
    {
        $now = time();
        $attempts = $_SESSION['_rate_limits'][$key] ?? [];
        $attempts = array_values(array_filter($attempts, static fn (int $time): bool => $time > $now - $seconds));
        $_SESSION['_rate_limits'][$key] = $attempts;
        return count($attempts) >= $maximum;
    }

    public static function hit(string $key): void
    {
        $_SESSION['_rate_limits'][$key][] = time();
    }
}
