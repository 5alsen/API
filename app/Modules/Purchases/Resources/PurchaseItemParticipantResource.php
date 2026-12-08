<?php

namespace App\Modules\Purchases\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Purchases\Models\PurchaseItemParticipant */
class PurchaseItemParticipantResource extends JsonResource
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
            'share_amount' => $this->money($this->share_amount),
        ];
    }
}
