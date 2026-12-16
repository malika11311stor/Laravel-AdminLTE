<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact decimal money arithmetic (AED). All amounts are handled as decimal
 * strings through bcmath; float is never used in a money path.
 *
 * Rounding policy: amounts are stored at 2 decimal places (fils). Any
 * intermediate result (e.g. a percentage commission) is rounded HALF-UP
 * (0.005 rounds away from zero to 0.01) exactly once, at the moment the
 * amount is fixed on a record. Sums and differences of already-rounded
 * amounts are exact and are never re-rounded.
 */
final class Money
{
    public const SCALE = 2;

    /** Normalize any DB/input value to a 2-decimal string, half-up. */
    public static function normalize(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }
        // Some DB drivers (SQLite) return DECIMAL columns as float; convert
        // at this boundary with fixed 2-decimal formatting, then stay exact.
        $value = is_float($value) ? number_format($value, self::SCALE, '.', '') : trim((string) $value);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException("قيمة مالية غير صالحة: {$value}");
        }

        return self::roundHalfUp($value);
    }

    public static function add(string|int|float|null ...$values): string
    {
        $sum = '0.00';
        foreach ($values as $value) {
            $sum = bcadd($sum, self::normalize($value), self::SCALE);
        }

        return $sum;
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b): string
    {
        return bcsub(self::normalize($a), self::normalize($b), self::SCALE);
    }

    /** Sum a column of models/rows exactly, without float. */
    public static function sum(iterable $items, string $key): string
    {
        $sum = '0.00';
        foreach ($items as $item) {
            $value = is_array($item) ? ($item[$key] ?? null) : ($item->{$key} ?? null);
            $sum = bcadd($sum, self::normalize($value === null ? null : (string) $value), self::SCALE);
        }

        return $sum;
    }

    /** Percentage of an amount, rounded half-up once to fils. */
    public static function percent(string|int|float|null $amount, string|int|float|null $percent): string
    {
        $raw = bcdiv(bcmul(self::normalize($amount), self::decimal($percent), 8), '100', 8);

        return self::roundHalfUp($raw);
    }

    public static function isPositive(string|int|float|null $value): bool
    {
        return bccomp(self::normalize($value), '0.00', self::SCALE) > 0;
    }

    /** Display formatting with thousands separators, no float involved. */
    public static function format(string|int|float|null $value): string
    {
        $normalized = self::normalize($value);
        $negative = str_starts_with($normalized, '-');
        [$whole, $fraction] = explode('.', ltrim($normalized, '-'));
        $grouped = strrev(implode(',', str_split(strrev($whole), 3)));

        return ($negative ? '-' : '') . $grouped . '.' . $fraction;
    }

    private static function decimal(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }
        $value = is_float($value) ? number_format($value, 4, '.', '') : trim((string) $value);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException("قيمة مالية غير صالحة: {$value}");
        }

        return $value;
    }

    private static function roundHalfUp(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $abs = ltrim($value, '-');
        $rounded = bcadd($abs, '0.005', self::SCALE);

        return $negative && bccomp($rounded, '0', self::SCALE) !== 0 ? '-' . $rounded : $rounded;
    }
}
