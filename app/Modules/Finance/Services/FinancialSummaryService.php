<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Data\OverviewData;
use App\Modules\Finance\Support\AggregateAmount;
use App\Modules\Finance\Support\ConfirmedPurchases;
use App\Modules\Housing\Models\Housing;
use App\Modules\Settlements\Enums\SettlementStatus;
use App\Shared\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FinancialSummaryService
{
    public function __construct(
        private readonly BalanceCalculationService $balances,
        private readonly DebtCalculationService $debts,
    ) {}

    public function overview(Housing $housing, ?string $from = null, ?string $to = null): OverviewData
    {
        $query = DB::table('purchases');
        ConfirmedPurchases::constrain($query, $housing, $from, $to);

        $purchases = $query
            ->selectRaw('COUNT(*) as confirmed_count, SUM(purchases.total_amount) as total_expenses')
            ->first();

        $ledger = $this->balances->ledger($housing, $from, $to);
        $expenses = AggregateAmount::money($purchases->total_expenses ?? null);
        $contributions = Money::zero();
        $consumption = Money::zero();

        foreach ($ledger->balances as $balance) {
            $contributions = $contributions->plus(Money::of($balance->totalPaid));
            $consumption = $consumption->plus(Money::of($balance->totalConsumed));
        }

        $snapshot = $this->debts->outstandingSnapshot($housing);
        $outstanding = $snapshot['outstanding'];
        $settlements = ($from !== null && $from !== '') || ($to !== null && $to !== '')
            ? $this->confirmedSettlementsTotal($housing, $from, $to)
            : $snapshot['settlements'];

        $this->assertInvariants($housing, $expenses, $contributions, $consumption, $outstanding, $outstanding);

        return new OverviewData(
            (int) $purchases->confirmed_count,
            $expenses->amount(),
            $contributions->amount(),
            $consumption->amount(),
            $outstanding->amount(),
            $outstanding->amount(),
            $ledger->activeMemberCount,
            $settlements->amount(),
        );
    }

    /**
     * Settlements use paid_at. Purchase figures above use purchased_at.
     */
    private function confirmedSettlementsTotal(Housing $housing, ?string $from, ?string $to): Money
    {
        $query = DB::table('settlements')
            ->where('housing_id', $housing->id)
            ->where('status', SettlementStatus::Confirmed->value);

        if ($from !== null && $from !== '') {
            $query->where('paid_at', '>=', Carbon::parse($from)->startOfDay());
        }

        if ($to !== null && $to !== '') {
            $query->where('paid_at', '<=', Carbon::parse($to)->endOfDay());
        }

        return AggregateAmount::money($query->sum('amount'));
    }

    private function assertInvariants(
        Housing $housing,
        Money $expenses,
        Money $contributions,
        Money $consumption,
        Money $receivables,
        Money $payables,
    ): void {
        $expensesMatch = $expenses->equals($contributions) && $contributions->equals($consumption);
        $netsMatch = $receivables->equals($payables);

        if ($expensesMatch && $netsMatch) {
            return;
        }

        Log::error('Finance overview invariant failed.', [
            'housing_id' => $housing->id,
            'total_expenses' => $expenses->amount(),
            'total_contributions' => $contributions->amount(),
            'total_consumption' => $consumption->amount(),
            'total_receivables' => $receivables->amount(),
            'total_payables' => $payables->amount(),
        ]);

        if (! app()->isProduction()) {
            throw new RuntimeException('Finance overview invariant failed.');
        }
    }
}
