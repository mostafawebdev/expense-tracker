<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money is stored as integer cents everywhere. These helpers are the only
 * place that turns what a human typed into that integer, and back again.
 */
final class Money
{
    /**
     * Parse a human amount ("1,250.75", "12", "0.5", "-30") into cents.
     * Strings are parsed digit by digit so no float ever touches the value.
     */
    public static function toCents(string|int|float|null $value): int
    {
        if ($value === null) {
            return 0;
        }

        if (is_int($value)) {
            return $value * 100;
        }

        if (is_float($value)) {
            $value = number_format($value, 2, '.', '');
        }

        $clean = str_replace([' ', ',', "\u{a0}"], '', trim($value));

        if ($clean === '' || $clean === '-') {
            throw new InvalidArgumentException('Amount is empty.');
        }

        if (! preg_match('/^(-?)(\d{1,12})(?:\.(\d{1,2}))?$/', $clean, $parts)) {
            throw new InvalidArgumentException("Cannot read \"{$value}\" as an amount.");
        }

        $sign = $parts[1] === '-' ? -1 : 1;
        $whole = (int) $parts[2];
        $fraction = (int) str_pad($parts[3] ?? '0', 2, '0');

        return $sign * (($whole * 100) + $fraction);
    }

    /** Plain decimal string with two places, no thousands separator. */
    public static function toDecimal(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Display string with thousands separators, e.g. "1,250.75". */
    public static function format(int $cents): string
    {
        $decimal = self::toDecimal($cents);
        $sign = str_starts_with($decimal, '-') ? '-' : '';
        $decimal = ltrim($decimal, '-');

        [$whole, $fraction] = explode('.', $decimal);
        $grouped = strrev(implode(',', str_split(strrev($whole), 3)));

        return $sign.$grouped.'.'.$fraction;
    }

    public static function withCurrency(int $cents, ?string $currency = null): string
    {
        return self::format($cents).' '.($currency ?: config('app.currency', 'EGP'));
    }
}
