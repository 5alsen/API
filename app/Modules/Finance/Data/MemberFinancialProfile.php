<?php

namespace App\Modules\Finance\Data;

readonly class MemberFinancialProfile
{
    /**
     * @param  list<PairwiseDebt>  $receivablesFrom
     * @param  list<PairwiseDebt>  $payablesTo
     */
    public function __construct(
        public int $memberId,
        public string $displayName,
        public string $status,
        public string $role,
        public string $totalPaid,
        public string $totalConsumed,
        public string $netBalance,
        public string $totalReceivables,
        public string $totalPayables,
        public string $totalSettlementsPaid,
        public string $totalSettlementsReceived,
        public array $receivablesFrom,
        public array $payablesTo,
    ) {}
}
