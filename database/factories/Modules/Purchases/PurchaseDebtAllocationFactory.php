<?php

namespace Database\Factories\Modules\Purchases;

use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test setup only. Confirmation does not use this factory.
 * PurchaseFactory::confirmed() does not create allocation rows.
 *
 * @extends Factory<PurchaseDebtAllocation>
 */
class PurchaseDebtAllocationFactory extends Factory
{
    protected $model = PurchaseDebtAllocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $housing = Housing::factory();

        return [
            'housing_id' => $housing,
            'purchase_id' => Purchase::factory()->for($housing),
            'debtor_member_id' => HousingMember::factory()->for($housing),
            'creditor_member_id' => HousingMember::factory()->for($housing),
            'amount' => '10.00',
            'created_at' => now(),
        ];
    }
}
