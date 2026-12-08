<?php

namespace App\Modules\Finance\Support;

use App\Shared\Support\Money;
use RuntimeException;

/**
 * Turns a SQL aggregate into Money.
 *
 * MySQL returns DECIMAL sums as strings. The SQLite PDO driver returns SUM()
 * as a float, so that branch converts through integer cents before any Money
 * value is built. Application code never compares those floats.
 */
final class AggregateAmount
{
    public static function money(mixed $value): Money
    {
        if ($value === null || $value === '') {
            return Money::zero();
        }

        if (is_int($value) || is_string($value)) {
            return Money::of($value);
        }

        if (is_float($value)) {
            return Money::fromCents((int) round($value * 100));
        }

        throw new RuntimeException('Unexpected aggregate money value.');
    }
}
