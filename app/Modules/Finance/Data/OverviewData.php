<?php

namespace App\Modules\Finance\Data;

readonly class OverviewData
{
    public function __construct(
        public int $confirmedPurchaseCount,
        public string $totalExpenses,
        public string $totalContributions,
        public string $totalConsumption,
        public string $totalReceivables,
        public string $totalPayables,
        public int $activeMemberCount,
        // Phase 4 will add: totalConfirmedSettlements
    ) {}
}
