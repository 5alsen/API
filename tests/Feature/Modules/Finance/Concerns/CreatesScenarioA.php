<?php

namespace Tests\Feature\Modules\Finance\Concerns;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Models\Purchase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;

trait CreatesScenarioA
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;

    /**
     * @return array{admin: User, housing: Housing, ahmed: HousingMember, mohamed: HousingMember, ali: HousingMember, mahmoud: HousingMember, purchase: Purchase}
     */
    protected function scenarioA(): array
    {
        [$admin, $housing, $ahmed] = $this->makeAdminHousing(['name' => 'Ahmed']);
        [, $mohamed] = $this->makeHousingMember($housing, userAttributes: ['name' => 'Mohamed']);
        [, $ali] = $this->makeHousingMember($housing, userAttributes: ['name' => 'Ali']);
        [, $mahmoud] = $this->makeHousingMember($housing, userAttributes: ['name' => 'Mahmoud']);
        $category = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Meals']);
        Sanctum::actingAs($admin);

        $purchase = $this->makePurchase($housing, $ahmed, $category, '300.00', [
            ['name' => 'Meal', 'total' => '100.00', 'shares' => [$ahmed->id => '50.00', $mohamed->id => '50.00']],
            ['name' => 'Drinks', 'total' => '100.00', 'shares' => [$mohamed->id => '50.00', $ali->id => '50.00']],
            ['name' => 'Sweets', 'total' => '100.00', 'shares' => [$ahmed->id => '33.34', $mohamed->id => '33.33', $mahmoud->id => '33.33']],
        ], [
            $ahmed->id => '100.00',
            $mohamed->id => '150.00',
            $ali->id => '50.00',
        ]);

        $this->assertSuccessEnvelope($this->confirmPurchase($purchase));

        return [
            'admin' => $admin,
            'housing' => $housing,
            'ahmed' => $ahmed,
            'mohamed' => $mohamed,
            'ali' => $ali,
            'mahmoud' => $mahmoud,
            'purchase' => $purchase->fresh(),
        ];
    }
}
