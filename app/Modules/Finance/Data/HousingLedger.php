<?php

namespace App\Modules\Finance\Data;

use Illuminate\Support\Collection;

readonly class HousingLedger
{
    /**
     * @param  Collection<int, MemberBalance>  $balances
     */
    public function __construct(
        public Collection $balances,
        public int $activeMemberCount,
    ) {}
}
