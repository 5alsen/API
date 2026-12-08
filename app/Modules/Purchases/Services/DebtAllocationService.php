<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Shared\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DebtAllocationService
{
    public function allocateForPurchase(Purchase $purchase): Collection
    {
        if ($purchase->status !== PurchaseStatus::Confirmed) {
            throw new RuntimeException('Debt allocation requires a confirmed purchase.');
        }

        $itemTotal = $this->sumColumn('purchase_items', 'total_price', $purchase->id, 'purchase_id');
        $paidTotal = $this->sumColumn('purchase_payments', 'amount', $purchase->id, 'purchase_id');

        if (Money::compare($itemTotal, (string) $purchase->total_amount) !== 0) {
            throw new RuntimeException('Debt allocation item totals do not match the purchase total.');
        }

        if (Money::compare($paidTotal, (string) $purchase->total_amount) !== 0) {
            throw new RuntimeException('Debt allocation payments do not match the purchase total.');
        }

        $paid = $this->groupedTotals(
            'purchase_payments',
            'member_id',
            'amount',
            $purchase->id,
        );
        $consumed = DB::table('purchase_item_participants')
            ->join('purchase_items', 'purchase_items.id', '=', 'purchase_item_participants.purchase_item_id')
            ->where('purchase_items.purchase_id', $purchase->id)
            ->selectRaw('purchase_item_participants.member_id as member_id, SUM(purchase_item_participants.share_amount) as total')
            ->groupBy('purchase_item_participants.member_id')
            ->pluck('total', 'member_id');

        $memberIds = collect(array_keys($paid->all()))
            ->merge(array_keys($consumed->all()))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->sort()
            ->values();

        /** @var array<int, Money> $creditors */
        $creditors = [];
        /** @var array<int, Money> $debtors */
        $debtors = [];

        foreach ($memberIds as $memberId) {
            $net = $this->moneyFromDriver($paid->get($memberId, $paid->get((string) $memberId, '0')))
                ->minus($this->moneyFromDriver($consumed->get($memberId, $consumed->get((string) $memberId, '0'))));

            if ($net->isPositive()) {
                $creditors[$memberId] = $net;
            } elseif ($net->isNegative()) {
                $debtors[$memberId] = Money::of(ltrim($net->amount(), '-'));
            }
        }

        ksort($creditors, SORT_NUMERIC);
        ksort($debtors, SORT_NUMERIC);

        $creditSum = $this->sumMoney($creditors);
        $debtSum = $this->sumMoney($debtors);

        if (Money::compare($creditSum, $debtSum) !== 0) {
            throw new RuntimeException('Debt allocation invariant violated.');
        }

        $rows = $this->pair($purchase, $debtors, $creditors);

        if ($rows !== []) {
            PurchaseDebtAllocation::query()->insert($rows);
        }

        return PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->get();
    }

    /**
     * @param  array<int, Money>  $debtors
     * @param  array<int, Money>  $creditors
     * @return list<array<string, mixed>>
     */
    private function pair(Purchase $purchase, array $debtors, array $creditors): array
    {
        $debtorRows = [];
        $creditorRows = [];

        foreach ($debtors as $memberId => $remaining) {
            $debtorRows[] = ['id' => $memberId, 'remaining' => $remaining];
        }

        foreach ($creditors as $memberId => $remaining) {
            $creditorRows[] = ['id' => $memberId, 'remaining' => $remaining];
        }

        $rows = [];
        $debtorIndex = 0;
        $creditorIndex = 0;
        $createdAt = now();

        while ($debtorIndex < count($debtorRows) && $creditorIndex < count($creditorRows)) {
            $debtorId = $debtorRows[$debtorIndex]['id'];
            $creditorId = $creditorRows[$creditorIndex]['id'];

            if ($debtorId === $creditorId) {
                throw new RuntimeException('Debt allocation produced a self-debt.');
            }

            $amount = $debtorRows[$debtorIndex]['remaining']->greaterThan($creditorRows[$creditorIndex]['remaining'])
                ? $creditorRows[$creditorIndex]['remaining']
                : $debtorRows[$debtorIndex]['remaining'];

            if (! $amount->isPositive()) {
                throw new RuntimeException('Debt allocation produced a non-positive amount.');
            }

            $rows[] = [
                'housing_id' => $purchase->housing_id,
                'purchase_id' => $purchase->id,
                'debtor_member_id' => $debtorId,
                'creditor_member_id' => $creditorId,
                'amount' => $amount->amount(),
                'created_at' => $createdAt,
            ];

            $debtorRows[$debtorIndex]['remaining'] = $debtorRows[$debtorIndex]['remaining']->minus($amount);
            $creditorRows[$creditorIndex]['remaining'] = $creditorRows[$creditorIndex]['remaining']->minus($amount);

            if ($debtorRows[$debtorIndex]['remaining']->isZero()) {
                $debtorIndex++;
            }

            if ($creditorRows[$creditorIndex]['remaining']->isZero()) {
                $creditorIndex++;
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, Money>  $amounts
     */
    private function sumMoney(array $amounts): Money
    {
        $sum = Money::zero();

        foreach ($amounts as $amount) {
            $sum = $sum->plus($amount);
        }

        return $sum;
    }

    private function sumColumn(string $table, string $column, int $purchaseId, string $foreignKey): Money
    {
        $values = DB::table($table)->where($foreignKey, $purchaseId)->pluck($column);
        $sum = Money::zero();

        foreach ($values as $value) {
            $sum = $sum->plus($this->moneyFromDriver($value));
        }

        return $sum;
    }

    private function groupedTotals(string $table, string $memberColumn, string $amountColumn, int $purchaseId): Collection
    {
        return DB::table($table)
            ->where('purchase_id', $purchaseId)
            ->selectRaw($memberColumn.', SUM('.$amountColumn.') as total')
            ->groupBy($memberColumn)
            ->pluck('total', $memberColumn);
    }

    /**
     * MySQL returns DECIMAL sums as strings. SQLite's driver may return a float;
     * that value is converted to the nearest cent before any further arithmetic.
     */
    private function moneyFromDriver(mixed $value): Money
    {
        if (is_int($value) || is_string($value)) {
            return Money::of($value);
        }

        if (is_float($value)) {
            return Money::fromCents((int) round($value * 100));
        }

        throw new RuntimeException('Unexpected money aggregate ['.get_debug_type($value).'].');
    }
}
