<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Data\HousingLedger;
use App\Modules\Finance\Data\MemberBalance;
use App\Modules\Finance\Support\AggregateAmount;
use App\Modules\Finance\Support\ConfirmedPurchases;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\MemberStatus;
use App\Shared\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BalanceCalculationService
{
    /**
     * Three queries: paid, consumed, and the housing's members.
     * Draft and cancelled purchases are excluded. Members with no activity
     * are still returned, with "0.00" on every money field.
     *
     * @return Collection<int, MemberBalance>
     */
    public function balancesForHousing(Housing $housing, ?string $from = null, ?string $to = null): Collection
    {
        return $this->ledger($housing, $from, $to)->balances;
    }

    /**
     * Same three queries as balancesForHousing, plus the active member count
     * taken from the member rows already loaded.
     */
    public function ledger(Housing $housing, ?string $from = null, ?string $to = null): HousingLedger
    {
        $paid = $this->paidTotals($housing, $from, $to);
        $consumed = $this->consumedTotals($housing, $from, $to);

        $members = HousingMember::query()
            ->where('housing_id', $housing->id)
            ->orderBy('id')
            ->get(['id', 'display_name', 'status']);

        $active = 0;
        $balances = $members->map(function (HousingMember $member) use ($paid, $consumed, &$active): MemberBalance {
            if ($member->status === MemberStatus::Active) {
                $active++;
            }

            return $this->balance(
                $member->id,
                $member->display_name,
                $this->amountFor($paid, $member->id),
                $this->amountFor($consumed, $member->id),
            );
        })->values();

        return new HousingLedger($balances, $active);
    }

    /**
     * Paid and consumed totals in one round-trip. Same confirmed-purchase
     * rules as the separate balance aggregates.
     *
     * @return array{paid: array<int, string>, consumed: array<int, string>}
     */
    public function activityTotals(Housing $housing, ?string $from = null, ?string $to = null): array
    {
        $paid = DB::table('purchase_payments')
            ->join('purchases', 'purchases.id', '=', 'purchase_payments.purchase_id')
            ->selectRaw("purchase_payments.member_id as member_id, SUM(purchase_payments.amount) as total, 'paid' as kind")
            ->groupBy('purchase_payments.member_id');
        ConfirmedPurchases::constrain($paid, $housing, $from, $to);

        $consumed = DB::table('purchase_item_participants')
            ->join('purchase_items', 'purchase_items.id', '=', 'purchase_item_participants.purchase_item_id')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->selectRaw("purchase_item_participants.member_id as member_id, SUM(purchase_item_participants.share_amount) as total, 'consumed' as kind")
            ->groupBy('purchase_item_participants.member_id');
        ConfirmedPurchases::constrain($consumed, $housing, $from, $to);

        $totals = ['paid' => [], 'consumed' => []];

        foreach ($paid->unionAll($consumed)->get() as $row) {
            $totals[$row->kind][(int) $row->member_id] = AggregateAmount::money($row->total)->amount();
        }

        return $totals;
    }

    /**
     * Two aggregate queries for one member. Does not load the rest of the housing.
     */
    public function balanceForMember(HousingMember $member): MemberBalance
    {
        $housing = new Housing;
        $housing->id = $member->housing_id;
        $housing->exists = true;

        $paid = $this->paidTotals($housing, null, null, $member->id);
        $consumed = $this->consumedTotals($housing, null, null, $member->id);

        return $this->balance(
            $member->id,
            $member->display_name,
            $this->amountFor($paid, $member->id),
            $this->amountFor($consumed, $member->id),
        );
    }

    private function balance(int $memberId, string $displayName, Money $paid, Money $consumed): MemberBalance
    {
        return new MemberBalance(
            $memberId,
            $displayName,
            $paid->amount(),
            $consumed->amount(),
            $paid->minus($consumed)->amount(),
        );
    }

    /**
     * @return Collection<int|string, mixed>
     */
    private function paidTotals(Housing $housing, ?string $from, ?string $to, ?int $memberId = null): Collection
    {
        $query = DB::table('purchase_payments')
            ->join('purchases', 'purchases.id', '=', 'purchase_payments.purchase_id');

        ConfirmedPurchases::constrain($query, $housing, $from, $to);

        if ($memberId !== null) {
            $query->where('purchase_payments.member_id', $memberId);
        }

        return $query
            ->selectRaw('purchase_payments.member_id as member_id, SUM(purchase_payments.amount) as total')
            ->groupBy('purchase_payments.member_id')
            ->pluck('total', 'member_id');
    }

    /**
     * @return Collection<int|string, mixed>
     */
    private function consumedTotals(Housing $housing, ?string $from, ?string $to, ?int $memberId = null): Collection
    {
        $query = DB::table('purchase_item_participants')
            ->join('purchase_items', 'purchase_items.id', '=', 'purchase_item_participants.purchase_item_id')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id');

        ConfirmedPurchases::constrain($query, $housing, $from, $to);

        if ($memberId !== null) {
            $query->where('purchase_item_participants.member_id', $memberId);
        }

        return $query
            ->selectRaw('purchase_item_participants.member_id as member_id, SUM(purchase_item_participants.share_amount) as total')
            ->groupBy('purchase_item_participants.member_id')
            ->pluck('total', 'member_id');
    }

    /**
     * @param  Collection<int|string, mixed>  $totals
     */
    private function amountFor(Collection $totals, int $memberId): Money
    {
        if ($totals->has($memberId)) {
            return AggregateAmount::money($totals->get($memberId));
        }

        if ($totals->has((string) $memberId)) {
            return AggregateAmount::money($totals->get((string) $memberId));
        }

        return Money::zero();
    }
}
