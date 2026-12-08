<?php

namespace App\Modules\Reports\Data;

readonly class MemberRow
{
    public function __construct(
        public int $id,
        public string $displayName,
        public string $status,
        public string $totalPaid,
        public string $totalConsumed,
        public string $netBalance,
        public int $purchaseCountAsPayer,
        public int $itemCountAsConsumer,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->displayName,
            'status' => $this->status,
            'total_paid' => $this->totalPaid,
            'total_consumed' => $this->totalConsumed,
            'net_balance' => $this->netBalance,
            'purchase_count_as_payer' => $this->purchaseCountAsPayer,
            'item_count_as_consumer' => $this->itemCountAsConsumer,
        ];
    }
}
