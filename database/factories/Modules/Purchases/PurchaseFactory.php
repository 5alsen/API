<?php

namespace Database\Factories\Modules\Purchases;

use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Draft by default.
 *
 * confirmed() and cancelled() only flip status and the matching timestamps.
 * They do not create debt allocations. A test that needs ledger rows must call
 * PurchaseService::confirm() so the allocation algorithm runs.
 *
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $housing = Housing::factory();

        return [
            'housing_id' => $housing,
            'title' => fake()->sentence(3),
            'total_amount' => '0.00',
            'purchased_at' => now()->subDay(),
            'notes' => null,
            'status' => PurchaseStatus::Draft,
            'created_by' => HousingMember::factory()->for($housing),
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
            'status' => PurchaseStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => PurchaseStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Entered by mistake.',
        ]);
    }
}
