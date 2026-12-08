<?php

namespace App\Modules\Purchases\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Purchases\Models\Purchase */
class PurchaseResource extends JsonResource
{
    use FormatsDecimals;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'total_amount' => $this->money($this->total_amount),
            'purchased_at' => $this->purchased_at?->toIso8601String(),
            'notes' => $this->notes,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'created_by' => $this->whenLoaded('creator', fn () => $this->memberSummary($this->creator)),
            'confirmed_by' => $this->whenLoaded('confirmer', fn () => $this->memberSummary($this->confirmer)),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'cancelled_by' => $this->whenLoaded('canceller', fn () => $this->memberSummary($this->canceller)),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => PurchaseItemResource::collection($this->items)),
            'payments' => $this->whenLoaded('payments', fn () => PurchasePaymentResource::collection($this->payments)),
            'debt_allocations' => $this->whenLoaded(
                'debtAllocations',
                fn () => PurchaseDebtAllocationResource::collection($this->debtAllocations)
            ),
        ];
    }
}
