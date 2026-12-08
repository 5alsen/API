<?php

namespace App\Modules\Finance\Resources;

use App\Modules\Finance\Data\MemberFinancialProfile;
use App\Modules\Finance\Data\PairwiseDebt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MemberFinancialProfile */
class MemberFinancialProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'member_id' => $this->memberId,
            'display_name' => $this->displayName,
            'status' => $this->status,
            'role' => $this->role,
            'total_paid' => $this->totalPaid,
            'total_consumed' => $this->totalConsumed,
            'net_balance' => $this->netBalance,
            'total_receivables' => $this->totalReceivables,
            'total_payables' => $this->totalPayables,
            'total_settlements_paid' => $this->totalSettlementsPaid,
            'total_settlements_received' => $this->totalSettlementsReceived,
            'receivables_from' => array_map(fn (PairwiseDebt $debt): array => $this->pair($debt), $this->receivablesFrom),
            'payables_to' => array_map(fn (PairwiseDebt $debt): array => $this->pair($debt), $this->payablesTo),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function pair(PairwiseDebt $debt): array
    {
        return [
            'counterparty' => [
                'id' => $debt->counterpartyId,
                'display_name' => $debt->counterpartyName,
            ],
            'amount' => $debt->amount,
            'direction' => $debt->direction,
        ];
    }
}
