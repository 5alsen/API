<?php

namespace App\Modules\Reports\Support;

use App\Shared\Support\Money;

/**
 * Splits 100.00% across amounts in 0.01% units.
 *
 * Each amount gets the floor of its exact share. Leftover units go to the
 * largest remainders. Equal remainders are awarded to the smaller id first.
 * The resulting strings sum to "100.00" when the total is positive.
 */
final class LargestRemainderPercentages
{
    /**
     * @param  array<int, string>  $amountsById
     * @return array<int, string>
     */
    public static function of(array $amountsById): array
    {
        if ($amountsById === []) {
            return [];
        }

        $cents = [];
        $total = 0;

        foreach ($amountsById as $id => $amount) {
            $value = Money::of($amount)->cents();
            $cents[(int) $id] = $value;
            $total += $value;
        }

        if ($total === 0) {
            return array_fill_keys(array_keys($cents), '0.00');
        }

        $units = [];
        $remainders = [];
        $allocated = 0;

        foreach ($cents as $id => $amount) {
            $numerator = $amount * 10000;
            $units[$id] = intdiv($numerator, $total);
            $remainders[$id] = $numerator % $total;
            $allocated += $units[$id];
        }

        $order = array_keys($cents);
        usort($order, function (int $left, int $right) use ($remainders): int {
            $byRemainder = $remainders[$right] <=> $remainders[$left];

            return $byRemainder !== 0 ? $byRemainder : $left <=> $right;
        });

        $left = 10000 - $allocated;

        foreach ($order as $id) {
            if ($left === 0) {
                break;
            }

            $units[$id]++;
            $left--;
        }

        $percentages = [];

        foreach ($units as $id => $unit) {
            $percentages[$id] = Money::fromCents($unit)->amount();
        }

        return $percentages;
    }
}
