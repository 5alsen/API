<?php

namespace App\Modules\Reports\Data;

readonly class TimeSeriesPoint
{
    public function __construct(
        public string $date,
        public string $amount,
        public int $purchaseCount,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'amount' => $this->amount,
            'purchase_count' => $this->purchaseCount,
        ];
    }
}
