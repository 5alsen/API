<?php

namespace App\Modules\Purchases\Resources;

use App\Shared\Support\Money;

trait FormatsDecimals
{
    protected function money(mixed $value): string
    {
        return Money::of(is_int($value) ? $value : (string) $value)->amount();
    }

    protected function quantity(mixed $value): string
    {
        return Money::roundHalfAwayFromZero((string) $value, 3);
    }

    /**
     * @return array{id: int, display_name: string}|null
     */
    protected function memberSummary(mixed $member): ?array
    {
        if ($member === null) {
            return null;
        }

        return [
            'id' => $member->id,
            'display_name' => $member->display_name,
        ];
    }
}
