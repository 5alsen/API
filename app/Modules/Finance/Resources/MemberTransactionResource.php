<?php

namespace App\Modules\Finance\Resources;

use App\Modules\Finance\Data\MemberTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MemberTransaction */
class MemberTransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->type === 'contribution') {
            return [
                'type' => 'contribution',
                'purchase_id' => $this->purchaseId,
                'purchase_title' => $this->purchaseTitle,
                'amount' => $this->amount,
                'date' => $this->date,
            ];
        }

        if ($this->type === 'consumption') {
            return [
                'type' => 'consumption',
                'purchase_id' => $this->purchaseId,
                'item_id' => $this->itemId,
                'product_name' => $this->productName,
                'amount' => $this->amount,
                'date' => $this->date,
            ];
        }

        if ($this->type === 'settlement_paid' || $this->type === 'settlement_received') {
            return [
                'type' => $this->type,
                'settlement_id' => $this->settlementId,
                'counterparty' => [
                    'id' => $this->counterpartyId,
                    'display_name' => $this->counterpartyName,
                ],
                'amount' => $this->amount,
                'date' => $this->date,
            ];
        }

        return [
            'type' => 'settlement',
            'settlement_id' => $this->settlementId,
            'counterparty' => [
                'id' => $this->counterpartyId,
                'display_name' => $this->counterpartyName,
            ],
            'amount' => $this->amount,
            'date' => $this->date,
        ];
    }
}
