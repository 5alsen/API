<?php

namespace App\Modules\Purchases\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Purchases\Models\PurchaseDebtAllocation */
class PurchaseDebtAllocationResource extends JsonResource
{
    use FormatsDecimals;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'debtor' => $this->whenLoaded('debtor', fn () => $this->memberSummary($this->debtor)),
            'creditor' => $this->whenLoaded('creditor', fn () => $this->memberSummary($this->creditor)),
            'amount' => $this->money($this->amount),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
