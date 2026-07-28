<?php

declare(strict_types=1);

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        $stored = $_SESSION[self::SESSION_KEY] ?? null;
        return is_string($token) && is_string($stored) && hash_equals($stored, $token);
    }

    public static function requireValid(?string $token): void
    {
        if (!self::verify($token)) {
            http_response_code(419);
            exit('نشست فرم منقضی شده است. لطفاً دوباره تلاش کنید.');
        }
    }
}
