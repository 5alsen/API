<?php

namespace Tests\Feature\Modules\Finance\Concerns;

use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Services\PurchaseService;
use App\Shared\Support\Money;
use Illuminate\Support\Collection;

trait ConfirmsPurchases
{
    protected function confirmLedger(Purchase $purchase, HousingMember $actor): Purchase
    {
        return app(PurchaseService::class)->confirm($purchase, $actor);
    }

    protected function cancelLedger(Purchase $purchase, HousingMember $actor): Purchase
    {
        return app(PurchaseService::class)->cancel($purchase, $actor, 'Cancelled so the read model excludes it.');
    }

    /**
     * @param  Collection<int, object{netBalance: string}>  $balances
     */
    protected function sumNets(Collection $balances): string
    {
        $sum = Money::zero();

        foreach ($balances as $balance) {
            $sum = $sum->plus(Money::of($balance->netBalance));
        }

        return $sum->amount();
    }

    protected function assertMoneyString(string $amount, bool $allowNegative = false): void
    {
        $pattern = $allowNegative ? '/^-?\d+\.\d{2}$/' : '/^\d+\.\d{2}$/';
        $this->assertMatchesRegularExpression($pattern, $amount);
    }
}
