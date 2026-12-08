<?php

namespace App\Modules\Settlements\Services;

use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\FinancialSummaryService;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Models\Settlement;
use App\Shared\Support\Money;
use RuntimeException;

/**
 * Post-write check. A failure is thrown inside the settlement transaction so
 * the status change rolls back.
 */
class SettlementIntegrity
{
    public function __construct(
        private readonly DebtCalculationService $debts,
        private readonly BalanceCalculationService $balances,
        private readonly FinancialSummaryService $summary,
    ) {}

    public function assert(Settlement $settlement): void
    {
        if (app()->isProduction()) {
            return;
        }

        $housing = Housing::query()->findOrFail($settlement->housing_id);
        $overview = $this->summary->overview($housing);

        if (Money::compare($overview->totalReceivables, $overview->totalPayables) !== 0) {
            throw new RuntimeException('Finance invariant failed after settlement.');
        }

        $sum = Money::zero();

        foreach ($this->balances->balancesForHousing($housing) as $balance) {
            $sum = $sum->plus(Money::of($balance->netBalance));
        }

        if (! $sum->isZero()) {
            throw new RuntimeException('Finance invariant failed after settlement.');
        }

        $outstanding = Money::of($this->debts->outstandingBetween(
            HousingMember::query()->findOrFail($settlement->from_member_id),
            HousingMember::query()->findOrFail($settlement->to_member_id),
        ));

        if ($outstanding->isNegative()) {
            throw new RuntimeException('Outstanding debt became negative.');
        }
    }
}
