<?php

namespace App\Modules\Reports\Data;

readonly class CategoryRow
{
    public function __construct(
        public int $id,
        public string $name,
        public string $amount,
        public string $percentage,
        public int $purchaseCount,
        public int $itemCount,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'amount' => $this->amount,
            'percentage' => $this->percentage,
            'purchase_count' => $this->purchaseCount,
            'item_count' => $this->itemCount,
        ];
    }
}
