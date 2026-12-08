<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Data\MemberTransaction;
use App\Modules\Finance\Support\AggregateAmount;
use App\Modules\Finance\Support\ConfirmedPurchases;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Enums\SettlementStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MemberTransactionService
{
    /**
     * Contributions and consumption from confirmed purchases, plus settlement
     * rows. Settlement rows are empty until Phase 4. The caller sorts and paginates.
     *
     * @return Collection<int, MemberTransaction>
     */
    public function forMember(HousingMember $member, ?string $type = null, ?string $from = null, ?string $to = null): Collection
    {
        $housing = new Housing;
        $housing->id = $member->housing_id;
        $housing->exists = true;

        $rows = collect();

        if ($type === null || $type === 'contribution') {
            $rows = $rows->concat($this->contributions($housing, $member, $from, $to));
        }

        if ($type === null || $type === 'consumption') {
            $rows = $rows->concat($this->consumption($housing, $member, $from, $to));
        }

        if ($type === null || $type === 'settlement') {
            $rows = $rows->concat($this->confirmedSettlementTransactions($member, $from, $to));
        }

        return $rows
            ->sort(fn (MemberTransaction $left, MemberTransaction $right): int => [
                $right->date,
                $right->purchaseId ?? 0,
                $right->itemId ?? 0,
                $right->settlementId ?? 0,
            ] <=> [
                $left->date,
                $left->purchaseId ?? 0,
                $left->itemId ?? 0,
                $left->settlementId ?? 0,
            ])
            ->values();
    }

    /**
     * Confirmed settlements only. Pending and cancelled rows are omitted.
     * `type=settlement` on the endpoint includes both directions.
     *
     * @return Collection<int, MemberTransaction>
     */
    public function confirmedSettlementTransactions(HousingMember $member, ?string $from = null, ?string $to = null): Collection
    {
        $housing = new Housing;
        $housing->id = $member->housing_id;
        $housing->exists = true;

        return $this->settlementRows($housing, $member, 'from_member_id', 'to_member_id', 'settlement_paid', $from, $to)
            ->concat($this->settlementRows($housing, $member, 'to_member_id', 'from_member_id', 'settlement_received', $from, $to))
            ->values();
    }

    /**
     * @return Collection<int, MemberTransaction>
     */
    private function settlementRows(
        Housing $housing,
        HousingMember $member,
        string $memberColumn,
        string $counterpartyColumn,
        string $type,
        ?string $from,
        ?string $to,
    ): Collection {
        $query = DB::table('settlements')
            ->join('housing_members as counterparties', 'counterparties.id', '=', 'settlements.'.$counterpartyColumn)
            ->where('settlements.housing_id', $housing->id)
            ->where('settlements.status', SettlementStatus::Confirmed->value)
            ->where('settlements.'.$memberColumn, $member->id);

        if ($from !== null && $from !== '') {
            $query->where('settlements.paid_at', '>=', Carbon::parse($from)->startOfDay());
        }

        if ($to !== null && $to !== '') {
            $query->where('settlements.paid_at', '<=', Carbon::parse($to)->endOfDay());
        }

        return $query->get([
            'settlements.id as settlement_id',
            'settlements.amount as amount',
            'settlements.paid_at as paid_at',
            'counterparties.id as counterparty_id',
            'counterparties.display_name as counterparty_name',
        ])->map(fn (object $row): MemberTransaction => new MemberTransaction(
            $type,
            AggregateAmount::money($row->amount)->amount(),
            Carbon::parse($row->paid_at)->toIso8601String(),
            null,
            null,
            null,
            null,
            (int) $row->settlement_id,
            (int) $row->counterparty_id,
            (string) $row->counterparty_name,
        ));
    }

    /**
     * @return Collection<int, MemberTransaction>
     */
    private function contributions(Housing $housing, HousingMember $member, ?string $from, ?string $to): Collection
    {
        $query = DB::table('purchase_payments')
            ->join('purchases', 'purchases.id', '=', 'purchase_payments.purchase_id')
            ->where('purchase_payments.member_id', $member->id);

        ConfirmedPurchases::constrain($query, $housing, $from, $to);

        return $query
            ->orderByDesc('purchases.purchased_at')
            ->get([
                'purchases.id as purchase_id',
                'purchases.title as purchase_title',
                'purchase_payments.amount as amount',
                'purchases.purchased_at as purchased_at',
            ])
            ->map(fn (object $row): MemberTransaction => new MemberTransaction(
                'contribution',
                AggregateAmount::money($row->amount)->amount(),
                Carbon::parse($row->purchased_at)->toIso8601String(),
                (int) $row->purchase_id,
                (string) $row->purchase_title,
            ));
    }

    /**
     * @return Collection<int, MemberTransaction>
     */
    private function consumption(Housing $housing, HousingMember $member, ?string $from, ?string $to): Collection
    {
        $query = DB::table('purchase_item_participants')
            ->join('purchase_items', 'purchase_items.id', '=', 'purchase_item_participants.purchase_item_id')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchase_item_participants.member_id', $member->id);

        ConfirmedPurchases::constrain($query, $housing, $from, $to);

        return $query
            ->orderByDesc('purchases.purchased_at')
            ->get([
                'purchases.id as purchase_id',
                'purchase_items.id as item_id',
                'purchase_items.product_name as product_name',
                'purchase_item_participants.share_amount as amount',
                'purchases.purchased_at as purchased_at',
            ])
            ->map(fn (object $row): MemberTransaction => new MemberTransaction(
                'consumption',
                AggregateAmount::money($row->amount)->amount(),
                Carbon::parse($row->purchased_at)->toIso8601String(),
                (int) $row->purchase_id,
                null,
                (int) $row->item_id,
                (string) $row->product_name,
            ));
    }
}
