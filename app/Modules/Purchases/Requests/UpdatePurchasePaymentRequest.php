<?php

namespace App\Modules\Purchases\Requests;

use Illuminate\Validation\Rule;

class UpdatePurchasePaymentRequest extends StorePurchasePaymentRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $purchase = $this->route('purchase');
        $purchaseId = is_object($purchase) ? $purchase->id : $purchase;
        $payment = $this->route('payment');
        $paymentId = is_object($payment) ? $payment->id : $payment;

        $rules['member_id'] = [
            'required',
            'integer',
            $this->activeMemberRule(),
            Rule::unique('purchase_payments', 'member_id')
                ->where('purchase_id', $purchaseId)
                ->ignore($paymentId),
        ];

        return $rules;
    }
}
