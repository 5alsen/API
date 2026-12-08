<?php

namespace Database\Factories\Modules\Settlements;

use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Enums\SettlementStatus;
use App\Modules\Settlements\Models\Settlement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pending by default.
 *
 * confirmed() and cancelled() only flip status and the matching timestamps.
 * They do not run SettlementService. DebtCalculationService treats status =
 * confirmed as a real reduction, so a test that needs the financial effect
 * must call SettlementService::confirm().
 *
 * @extends Factory<Settlement>
 */
class SettlementFactory extends Factory
{
    protected $model = Settlement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'housing_id' => Housing::factory(),
            'from_member_id' => HousingMember::factory(),
            'to_member_id' => HousingMember::factory(),
            'amount' => '10.00',
            'paid_at' => now()->subHour(),
            'status' => SettlementStatus::Pending,
            'notes' => null,
            'created_by' => HousingMember::factory(),
            'confirmed_by' => null,
            'confirmed_at' => null,
            'cancelled_by' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => SettlementStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => SettlementStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Entered against the wrong member.',
        ]);
    }
}
