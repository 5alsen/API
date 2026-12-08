<?php

namespace App\Modules\Finance\Data;

readonly class MemberBalanceDetail
{
    public function __construct(
        public int $memberId,
        public string $displayName,
        public string $totalPaid,
        public string $totalConsumed,
        public string $netBalance,
        public string $totalReceivables,
        public string $totalPayables,
    ) {}
}
