<?php

namespace App\Modules\Finance\Support;

use App\Modules\Housing\Models\Housing;
use App\Modules\Purchases\Enums\PurchaseStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;

final class ConfirmedPurchases
{
    public static function constrain(Builder $query, Housing $housing, ?string $from = null, ?string $to = null): Builder
    {
        $query->where('purchases.housing_id', $housing->id)
            ->where('purchases.status', PurchaseStatus::Confirmed->value);

        if ($from !== null && $from !== '') {
            $query->where('purchases.purchased_at', '>=', Carbon::parse($from)->startOfDay());
        }

        if ($to !== null && $to !== '') {
            $query->where('purchases.purchased_at', '<=', Carbon::parse($to)->endOfDay());
        }

        return $query;
    }
}
