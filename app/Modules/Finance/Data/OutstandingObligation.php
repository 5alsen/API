<?php

namespace App\Modules\Finance\Data;

/**
 * One housing-wide debtor → creditor obligation.
 *
 * PairwiseDebt is one member's view of a counterparty, so it cannot carry
 * both sides. The housing debts endpoint uses this object and still renders
 * through PairwiseDebtResource.
 */
readonly class OutstandingObligation
{
    public function __construct(
        public int $debtorId,
        public string $debtorName,
        public int $creditorId,
        public string $creditorName,
        public string $amount,
    ) {}
}
