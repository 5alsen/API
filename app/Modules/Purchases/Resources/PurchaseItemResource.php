<?php

namespace App\Modules\Purchases\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Purchases\Models\PurchaseItem */
class PurchaseItemResource extends JsonResource
{
    use FormatsDecimals;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_name' => $this->product_name,
            'quantity' => $this->quantity($this->quantity),
            'unit_price' => $this->money($this->unit_price),
            'total_price' => $this->money($this->total_price),
            'notes' => $this->notes,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'participants' => $this->whenLoaded(
                'participants',
                fn () => PurchaseItemParticipantResource::collection($this->participants)
            ),
        ];
    }
}
