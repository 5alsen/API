<?php

namespace App\Modules\Purchases\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Purchases\Models\PurchasePayment */
class PurchasePaymentResource extends JsonResource
{
    use FormatsDecimals;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member' => $this->whenLoaded('member', fn () => $this->memberSummary($this->member)),
            'amount' => $this->money($this->amount),
            'notes' => $this->notes,
        ];
    }
}
