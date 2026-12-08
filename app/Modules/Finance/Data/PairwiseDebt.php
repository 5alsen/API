<?php

namespace App\Modules\Finance\Data;

readonly class PairwiseDebt
{
    public function __construct(
        public int $counterpartyId,
        public string $counterpartyName,
        public string $amount,
        public string $direction,
    ) {}
}
