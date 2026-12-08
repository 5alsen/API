<?php

namespace Tests\Feature\Modules\Settlements\Concerns;

use App\Models\User;
use App\Modules\Members\Models\HousingMember;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;

trait CreatesSettlements
{
    use CreatesScenarioA;

    protected function actAsMember(HousingMember $member): void
    {
        Sanctum::actingAs(User::query()->findOrFail($member->user_id));
    }

    /**
     * @return array<string, mixed>
     */
    protected function settlementPayload(int $from, int $to, string $amount, string $paidAt = '2026-12-01T10:00:00+00:00'): array
    {
        return [
            'from_member_id' => $from,
            'to_member_id' => $to,
            'amount' => $amount,
            'paid_at' => $paidAt,
        ];
    }
}
