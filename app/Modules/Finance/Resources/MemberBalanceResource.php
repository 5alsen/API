<?php

namespace App\Modules\Finance\Resources;

use App\Modules\Finance\Data\MemberBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MemberBalance */
class MemberBalanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'member_id' => $this->memberId,
            'display_name' => $this->displayName,
            'total_paid' => $this->totalPaid,
            'total_consumed' => $this->totalConsumed,
            'net_balance' => $this->netBalance,
        ];
    }
}
