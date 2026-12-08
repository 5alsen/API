<?php

namespace App\Modules\Purchases\Requests;

use App\Modules\Purchases\Models\PurchaseItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseItemParticipantRequest extends FormRequest
{
    use ResolvesCurrentHousing;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $itemId = $item instanceof PurchaseItem ? $item->id : $item;
        $total = $item instanceof PurchaseItem ? $item->total_price : '0';

        return [
            'member_id' => [
                'required',
                'integer',
                Rule::exists('housing_members', 'id')->where(fn ($query) => $query
                    ->where('housing_id', $this->currentHousingId())
                    ->where('status', 'active')),
                Rule::unique('purchase_item_participants', 'member_id')->where('purchase_item_id', $itemId),
            ],
            'share_amount' => ['nullable', 'numeric', 'gt:0', 'lte:'.$total, 'decimal:0,2'],
        ];
    }
}
