<?php

namespace App\Modules\Settlements\Resources;

use App\Modules\Purchases\Resources\FormatsDecimals;
use App\Modules\Settlements\Models\Settlement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Settlement */
class SettlementResource extends JsonResource
{
    use FormatsDecimals;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_member' => $this->memberSummary($this->fromMember),
            'to_member' => $this->memberSummary($this->toMember),
            'amount' => $this->money($this->amount),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],
            'notes' => $this->notes,
            'created_by' => $this->memberSummary($this->createdBy),
            'confirmed_by' => $this->memberSummary($this->confirmedBy),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'cancelled_by' => $this->memberSummary($this->cancelledBy),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
