<?php

namespace App\Modules\Finance\Resources;

use App\Modules\Finance\Data\OverviewData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OverviewData */
class OverviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'confirmed_purchase_count' => $this->confirmedPurchaseCount,
            'total_expenses' => $this->totalExpenses,
            'total_contributions' => $this->totalContributions,
            'total_consumption' => $this->totalConsumption,
            'total_receivables' => $this->totalReceivables,
            'total_payables' => $this->totalPayables,
            'active_member_count' => $this->activeMemberCount,
            'total_confirmed_settlements' => $this->totalConfirmedSettlements,
        ];
    }
}
