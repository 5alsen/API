<?php

namespace Tests\Feature\Modules\Reports;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class ReportsIsolationTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_each_housing_sees_only_its_own_confirmed_spending(): void
    {
        $scenario = $this->scenarioA();
        [$otherUser, $otherHousing, $otherMember] = $this->makeAdminHousing(['name' => 'Other']);
        $category = \App\Modules\Categories\Models\Category::factory()->create([
            'housing_id' => $otherHousing->id,
            'name' => 'Other meals',
        ]);
        Sanctum::actingAs($otherUser);
        $purchase = $this->makePurchase($otherHousing, $otherMember, $category, '10.00', [[
            'name' => 'Snack',
            'total' => '10.00',
            'shares' => [$otherMember->id => '10.00'],
        ]], [$otherMember->id => '10.00']);
        $this->confirmPurchase($purchase)->assertOk();

        $other = $this->getJson('/api/v1/reports/expenses');
        $this->assertSame('10.00', $other->json('data.total'));
        $this->assertSame('0.00', $this->getJson('/api/v1/reports/overview')->json('data.finance.total_receivables'));

        Sanctum::actingAs($scenario['admin']);
        $this->assertSame('300.00', $this->getJson('/api/v1/reports/expenses')->json('data.total'));
        $this->assertSame('33.33', $this->getJson('/api/v1/reports/overview')->json('data.finance.total_receivables'));
    }
}
