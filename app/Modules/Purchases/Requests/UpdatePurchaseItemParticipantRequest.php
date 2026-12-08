<?php

namespace App\Modules\Purchases\Requests;

use App\Modules\Purchases\Models\PurchaseItem;
use Illuminate\Validation\Rule;

class UpdatePurchaseItemParticipantRequest extends StorePurchaseItemParticipantRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $itemId = $item instanceof PurchaseItem ? $item->id : $item;
        $total = $item instanceof PurchaseItem ? $item->total_price : '0';
        $participant = $this->route('participant');
        $participantId = is_object($participant) ? $participant->id : $participant;

        return [
            'member_id' => [
                'required',
                'integer',
                Rule::exists('housing_members', 'id')->where(fn ($query) => $query
                    ->where('housing_id', $this->currentHousingId())
                    ->where('status', 'active')),
                Rule::unique('purchase_item_participants', 'member_id')
                    ->where('purchase_item_id', $itemId)
                    ->ignore($participantId),
            ],
            'share_amount' => ['nullable', 'numeric', 'gt:0', 'lte:'.$total, 'decimal:0,2'],
        ];
    }
}
