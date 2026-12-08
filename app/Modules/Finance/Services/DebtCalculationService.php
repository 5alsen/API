<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Data\OutstandingObligation;
use App\Modules\Finance\Data\PairwiseDebt;
use App\Modules\Finance\Support\AggregateAmount;
use App\Modules\Finance\Support\ConfirmedPurchases;
use App\Modules\Housing\Models\Housing;
use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Enums\SettlementStatus;
use App\Shared\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use stdClass;

class DebtCalculationService
{
    /**
     * Confirmed pairwise debts for the housing, sorted by debtor id then creditor id.
     *
     * Outstanding = original allocation − confirmed settlements. Phase 3 has no
     * settlements, so outstanding equals the original allocation.
     *
     * @return Collection<int, OutstandingObligation>
     */
    public function outstandingDebtsForHousing(Housing $housing): Collection
    {
        $original = $this->originalDebts($housing);
        $settled = $this->settlementTotals($housing);
        $this->warnWhenSettlementsExceedOriginal($housing, $original, $settled);

        return $original
            ->map(function (stdClass $row) use ($settled): ?OutstandingObligation {
                $net = $this->outstanding(
                    AggregateAmount::money($row->total),
                    $settled[$this->pairKey((int) $row->debtor_member_id, (int) $row->creditor_member_id)] ?? Money::zero(),
                );

                if ($net->isZero()) {
                    return null;
                }

                return new OutstandingObligation(
                    (int) $row->debtor_member_id,
                    (string) $row->debtor_name,
                    (int) $row->creditor_member_id,
                    (string) $row->creditor_name,
                    $net->amount(),
                );
            })
            ->filter()
            ->sort(fn (OutstandingObligation $left, OutstandingObligation $right): int => [
                $left->debtorId,
                $left->creditorId,
            ] <=> [
                $right->debtorId,
                $right->creditorId,
            ])
            ->values();
    }

    /**
     * @return array{receivables_from: Collection<int, PairwiseDebt>, payables_to: Collection<int, PairwiseDebt>}
     */
    public function outstandingDebtsForMember(HousingMember $member): array
    {
        $housing = new Housing;
        $housing->id = $member->housing_id;
        $housing->exists = true;

        $receivables = collect();
        $payables = collect();

        foreach ($this->outstandingDebtsForHousing($housing) as $debt) {
            if ($debt->creditorId === $member->id) {
                $receivables->push(new PairwiseDebt(
                    $debt->debtorId,
                    $debt->debtorName,
                    $debt->amount,
                    'receivable',
                ));
            }

            if ($debt->debtorId === $member->id) {
                $payables->push(new PairwiseDebt(
                    $debt->creditorId,
                    $debt->creditorName,
                    $debt->amount,
                    'payable',
                ));
            }
        }

        return [
            'receivables_from' => $receivables
                ->sortBy(fn (PairwiseDebt $debt): int => $debt->counterpartyId)
                ->values(),
            'payables_to' => $payables
                ->sortBy(fn (PairwiseDebt $debt): int => $debt->counterpartyId)
                ->values(),
        ];
    }

    /**
     * What $from still owes $to. "0.00" when there is no remaining obligation.
     * One allocation aggregate. Settlements are applied through the same hook
     * the housing list uses, which currently adds nothing.
     */
    public function outstandingBetween(HousingMember $from, HousingMember $to): string
    {
        if ($from->housing_id !== $to->housing_id) {
            return Money::zero()->amount();
        }

        $housing = new Housing;
        $housing->id = $from->housing_id;
        $housing->exists = true;

        $query = DB::table('purchase_debt_allocations')
            ->join('purchases', 'purchases.id', '=', 'purchase_debt_allocations.purchase_id')
            ->where('purchase_debt_allocations.debtor_member_id', $from->id)
            ->where('purchase_debt_allocations.creditor_member_id', $to->id);

        ConfirmedPurchases::constrain($query, $housing);

        $original = AggregateAmount::money($query->sum('purchase_debt_allocations.amount'));
        $settled = $this->settlementTotals($housing)[$this->pairKey($from->id, $to->id)] ?? Money::zero();

        return $this->outstanding($original, $settled)->amount();
    }

    /**
     * Current outstanding total and the all-time confirmed settlement total.
     *
     * One query. Outstanding is the sum of max(0, original − confirmed) for
     * each direction. A date range does not apply: debt is a snapshot.
     *
     * @return array{outstanding: Money, settlements: Money}
     */
    public function outstandingSnapshot(Housing $housing): array
    {
        $rows = DB::select(
            'select debtor_member_id, creditor_member_id, sum(original_amount) as original_amount, sum(settled_amount) as settled_amount
             from (
                select purchase_debt_allocations.debtor_member_id as debtor_member_id,
                       purchase_debt_allocations.creditor_member_id as creditor_member_id,
                       purchase_debt_allocations.amount as original_amount,
                       0 as settled_amount
                from purchase_debt_allocations
                inner join purchases on purchases.id = purchase_debt_allocations.purchase_id
                where purchases.housing_id = ? and purchases.status = ?
                union all
                select settlements.from_member_id,
                       settlements.to_member_id,
                       0,
                       settlements.amount
                from settlements
                where settlements.housing_id = ? and settlements.status = ?
             ) pairs
             group by debtor_member_id, creditor_member_id',
            [
                $housing->id,
                PurchaseStatus::Confirmed->value,
                $housing->id,
                SettlementStatus::Confirmed->value,
            ],
        );

        $outstanding = Money::zero();
        $settlements = Money::zero();

        foreach ($rows as $row) {
            $original = AggregateAmount::money($row->original_amount);
            $settled = AggregateAmount::money($row->settled_amount);
            $settlements = $settlements->plus($settled);
            $outstanding = $outstanding->plus($this->outstanding($original, $settled));
        }

        return [
            'outstanding' => $outstanding,
            'settlements' => $settlements,
        ];
    }

    /**
     * Confirmed settlements grouped by debtor → creditor.
     * Pending and cancelled rows are excluded, so cancelling a confirmed
     * settlement puts the debt back without deleting the row.
     *
     * @return Collection<int, array{from_member_id: int, to_member_id: int, total: string}>
     */
    public function confirmedSettlementsForHousing(Housing $housing): Collection
    {
        return DB::table('settlements')
            ->where('housing_id', $housing->id)
            ->where('status', SettlementStatus::Confirmed->value)
            ->selectRaw('from_member_id, to_member_id, SUM(amount) as total')
            ->groupBy('from_member_id', 'to_member_id')
            ->get()
            ->map(fn (object $row): array => [
                'from_member_id' => (int) $row->from_member_id,
                'to_member_id' => (int) $row->to_member_id,
                'total' => AggregateAmount::money($row->total)->amount(),
            ]);
    }

    /**
     * @return Collection<int, stdClass>
     */
    private function originalDebts(Housing $housing): Collection
    {
        $query = DB::table('purchase_debt_allocations')
            ->join('purchases', 'purchases.id', '=', 'purchase_debt_allocations.purchase_id')
            ->join('housing_members as debtors', 'debtors.id', '=', 'purchase_debt_allocations.debtor_member_id')
            ->join('housing_members as creditors', 'creditors.id', '=', 'purchase_debt_allocations.creditor_member_id');

        ConfirmedPurchases::constrain($query, $housing);

        return $query
            ->selectRaw('purchase_debt_allocations.debtor_member_id as debtor_member_id, purchase_debt_allocations.creditor_member_id as creditor_member_id, debtors.display_name as debtor_name, creditors.display_name as creditor_name, SUM(purchase_debt_allocations.amount) as total')
            ->groupBy(
                'purchase_debt_allocations.debtor_member_id',
                'purchase_debt_allocations.creditor_member_id',
                'debtors.display_name',
                'creditors.display_name',
            )
            ->get();
    }

    /**
     * @return array<string, Money>
     */
    private function settlementTotals(Housing $housing): array
    {
        $totals = [];

        foreach ($this->confirmedSettlementsForHousing($housing) as $row) {
            $key = $this->pairKey((int) $row['from_member_id'], (int) $row['to_member_id']);
            $totals[$key] = ($totals[$key] ?? Money::zero())->plus(AggregateAmount::money($row['total']));
        }

        return $totals;
    }

    /**
     * A cancelled purchase can leave a confirmed settlement larger than the
     * remaining allocation. Outstanding is clamped to 0.00 so reads do not
     * fail. Phase 6 can turn the warning into a formal repair.
     *
     * @param  Collection<int, stdClass>  $original
     * @param  array<string, Money>  $settled
     */
    private function warnWhenSettlementsExceedOriginal(Housing $housing, Collection $original, array $settled): void
    {
        if ($settled === [] || app()->isProduction()) {
            return;
        }

        $bases = [];

        foreach ($original as $row) {
            $bases[$this->pairKey((int) $row->debtor_member_id, (int) $row->creditor_member_id)] = AggregateAmount::money($row->total);
        }

        foreach ($settled as $key => $amount) {
            $base = $bases[$key] ?? Money::zero();

            if ($amount->greaterThan($base)) {
                Log::warning('Confirmed settlements exceed the original debt. Outstanding is clamped to 0.00.', [
                    'housing_id' => $housing->id,
                    'pair' => $key,
                    'original' => $base->amount(),
                    'settled' => $amount->amount(),
                ]);
            }
        }
    }

    private function outstanding(Money $original, Money $settled): Money
    {
        $net = $original->minus($settled);

        if ($net->isNegative()) {
            if (! app()->isProduction()) {
                Log::warning('Confirmed settlements exceed the original debt. Outstanding is clamped to 0.00.', [
                    'original' => $original->amount(),
                    'settled' => $settled->amount(),
                ]);
            }

            return Money::zero();
        }

        return $net;
    }

    private function pairKey(int $debtorId, int $creditorId): string
    {
        return $debtorId.':'.$creditorId;
    }
}
