<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Data\MemberBalance;
use App\Modules\Finance\Data\MemberBalanceDetail;
use App\Modules\Finance\Data\MemberFinancialProfile;
use App\Modules\Finance\Data\PairwiseDebt;
use App\Modules\Finance\Support\AggregateAmount;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Enums\SettlementStatus;
use App\Shared\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MemberFinancialProfileService
{
    public function __construct(
        private readonly BalanceCalculationService $balances,
        private readonly DebtCalculationService $debts,
    ) {}

    public function profile(HousingMember $member): MemberFinancialProfile
    {
        $balance = $this->balances->balanceForMember($member);
        $debts = $this->debts->outstandingDebtsForMember($member);
        $receivables = $this->sumAmounts($debts['receivables_from']);
        $payables = $this->sumAmounts($debts['payables_to']);
        $settlements = $this->settlementTotals($member);

        return new MemberFinancialProfile(
            $member->id,
            $member->display_name,
            $member->status->value,
            $member->role->value,
            $balance->totalPaid,
            $balance->totalConsumed,
            $balance->netBalance,
            $receivables,
            $payables,
            $settlements['paid'],
            $settlements['received'],
            $debts['receivables_from']->all(),
            $debts['payables_to']->all(),
        );
    }

    /**
     * @return array{paid: string, received: string}
     */
    private function settlementTotals(HousingMember $member): array
    {
        $row = DB::table('settlements')
            ->where('housing_id', $member->housing_id)
            ->where('status', SettlementStatus::Confirmed->value)
            ->where(function ($query) use ($member): void {
                $query->where('from_member_id', $member->id)
                    ->orWhere('to_member_id', $member->id);
            })
            ->selectRaw(
                'SUM(CASE WHEN from_member_id = ? THEN amount ELSE 0 END) as paid, SUM(CASE WHEN to_member_id = ? THEN amount ELSE 0 END) as received',
                [$member->id, $member->id]
            )
            ->first();

        return [
            'paid' => AggregateAmount::money($row->paid ?? null)->amount(),
            'received' => AggregateAmount::money($row->received ?? null)->amount(),
        ];
    }

    /**
     * Balances plus each member's receivable and payable totals.
     * The debt list is one extra query on top of the three balance queries.
     *
     * @return Collection<int, MemberBalanceDetail>
     */
    public function memberBalances(Housing $housing): Collection
    {
        $balances = $this->balances->balancesForHousing($housing);
        $receivable = [];
        $payable = [];

        foreach ($this->debts->outstandingDebtsForHousing($housing) as $debt) {
            $receivable[$debt->creditorId] = ($receivable[$debt->creditorId] ?? Money::zero())->plus(Money::of($debt->amount));
            $payable[$debt->debtorId] = ($payable[$debt->debtorId] ?? Money::zero())->plus(Money::of($debt->amount));
        }

        return $balances->map(function (MemberBalance $balance) use ($receivable, $payable): MemberBalanceDetail {
            return new MemberBalanceDetail(
                $balance->memberId,
                $balance->displayName,
                $balance->totalPaid,
                $balance->totalConsumed,
                $balance->netBalance,
                ($receivable[$balance->memberId] ?? Money::zero())->amount(),
                ($payable[$balance->memberId] ?? Money::zero())->amount(),
            );
        })->values();
    }

    /**
     * @param  Collection<int, PairwiseDebt>  $debts
     */
    private function sumAmounts(Collection $debts): string
    {
        $sum = Money::zero();

        foreach ($debts as $debt) {
            $sum = $sum->plus(Money::of($debt->amount));
        }

        return $sum->amount();
    }
}
