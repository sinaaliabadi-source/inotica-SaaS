<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $base = rtrim((string) ($GLOBALS['config']['app']['base_url'] ?? ''), '/');
    return $base . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function toman(int|float|string $amount): string
{
    return number_format((float) $amount, 0, '.', ',') . ' تومان';
}

function evaluation_label(string $level): string
{
    return ['unverified'=>'تأییدنشده', 'tested'=>'تست‌شده', 'audited'=>'ممیزی‌شده'][$level] ?? 'نامشخص';
}

function status_label(string $status): string
{
    return ['open'=>'باز', 'reviewing'=>'در حال بررسی', 'building'=>'در حال ساخت', 'closed'=>'بسته'][$status] ?? $status;
}

function query_url(array $changes): string
{
    $query = array_merge($_GET, $changes);
    $query = array_filter($query, static fn (mixed $value): bool => is_scalar($value) && (string)$value !== '');
    return '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

/** @return array{0:int,1:int,2:int} */
function gregorian_to_jalali(int $gy, int $gm, int $gd): array
{
    $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = $gm > 2 ? $gy + 1 : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        return [$jy, 1 + intdiv($days, 31), 1 + ($days % 31)];
    }
    return [$jy, 7 + intdiv($days - 186, 30), 1 + (($days - 186) % 30)];
}

function jalali_date(string|DateTimeInterface|null $date = null, bool $withTime = false): string
{
    $value = $date instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($date) : new DateTimeImmutable($date ?? 'now');
    [$year, $month, $day] = gregorian_to_jalali((int) $value->format('Y'), (int) $value->format('n'), (int) $value->format('j'));
    $formatted = sprintf('%04d/%02d/%02d', $year, $month, $day);
    return $withTime ? $formatted . ' - ' . $value->format('H:i') : $formatted;
}
