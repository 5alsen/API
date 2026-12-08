<?php

namespace App\Modules\Purchases\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchasePaymentRequest extends FormRequest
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
        $purchase = $this->route('purchase');
        $purchaseId = is_object($purchase) ? $purchase->id : $purchase;

        return [
            'member_id' => [
                'required',
                'integer',
                $this->activeMemberRule(),
                Rule::unique('purchase_payments', 'member_id')->where('purchase_id', $purchaseId),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'lte:9999999999.99', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function activeMemberRule(): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('housing_members', 'id')->where(fn ($query) => $query
            ->where('housing_id', $this->currentHousingId())
            ->where('status', 'active'));
    }
}
