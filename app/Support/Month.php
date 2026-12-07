<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The month a page is looking at: "?month=2026-11", or the current one.
 * Anything that is not a real month falls back rather than 404s, so an old
 * bookmark still lands on a working page.
 */
final class Month
{
    public static function fromRequest(Request $request): string
    {
        return self::valid($request->query('month')) ?? now()->format('Y-m');
    }

    public static function valid(mixed $month): ?string
    {
        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1
            ? $month
            : null;
    }
}
