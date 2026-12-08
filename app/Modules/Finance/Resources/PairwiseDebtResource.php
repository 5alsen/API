<?php

namespace App\Modules\Finance\Resources;

use App\Modules\Finance\Data\OutstandingObligation;
use App\Modules\Finance\Data\PairwiseDebt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OutstandingObligation|PairwiseDebt */
class PairwiseDebtResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof PairwiseDebt) {
            return [
                'counterparty' => [
                    'id' => $this->counterpartyId,
                    'display_name' => $this->counterpartyName,
                ],
                'amount' => $this->amount,
                'direction' => $this->direction,
            ];
        }

        return [
            'debtor' => [
                'id' => $this->debtorId,
                'display_name' => $this->debtorName,
            ],
            'creditor' => [
                'id' => $this->creditorId,
                'display_name' => $this->creditorName,
            ],
            'amount' => $this->amount,
        ];
    }
}
