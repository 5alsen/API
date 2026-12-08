<?php

namespace App\Modules\Finance\Data;

readonly class MemberTransaction
{
    public function __construct(
        public string $type,
        public string $amount,
        public string $date,
        public ?int $purchaseId = null,
        public ?string $purchaseTitle = null,
        public ?int $itemId = null,
        public ?string $productName = null,
        public ?int $settlementId = null,
        public ?int $counterpartyId = null,
        public ?string $counterpartyName = null,
    ) {}
}
