<?php

namespace App\Modules\Finance\Data;

readonly class MemberBalance
{
    public function __construct(
        public int $memberId,
        public string $displayName,
        public string $totalPaid,
        public string $totalConsumed,
        public string $netBalance,
    ) {}
}
