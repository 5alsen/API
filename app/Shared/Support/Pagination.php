<?php

namespace App\Shared\Support;

use Illuminate\Http\Request;

final class Pagination
{
    public static function perPage(Request $request): int
    {
        $raw = $request->query('per_page');

        if ($raw === null || $raw === '') {
            return 20;
        }

        if (! is_numeric($raw)) {
            return 20;
        }

        $perPage = (int) $raw;

        if ($perPage < 1) {
            return 20;
        }

        return min($perPage, 100);
    }
}
