<?php

namespace Tests\Feature\Modules\Reports;

use App\Modules\Categories\Models\Category;
use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class ReportsCategoriesTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_scenario_a_is_one_category_because_the_lines_share_meals(): void
    {
        $this->scenarioA();

        $response = $this->getJson('/api/v1/reports/categories');

        $this->assertSuccessEnvelope($response);
        $this->assertSame('300.00', $response->json('data.total'));
        $this->assertCount(1, $response->json('data.categories'));
        $this->assertSame('Meals', $response->json('data.categories.0.name'));
        $this->assertSame('300.00', $response->json('data.categories.0.amount'));
        $this->assertSame('100.00', $response->json('data.categories.0.percentage'));
        $this->assertSame(1, $response->json('data.categories.0.purchase_count'));
        $this->assertSame(3, $response->json('data.categories.0.item_count'));
    }

    public function test_equal_categories_use_largest_remainder_and_keep_inactive_history(): void
    {
        [, $housing, $members, $unused] = $this->household(2);
        [$payer, $consumer] = $members;
        $meals = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Meals']);
        $drinks = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Drinks']);
        $sweets = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Sweets']);
        $purchase = $this->makePurchase($housing, $payer, $meals, '300.00', [
            ['name' => 'Meal', 'total' => '100.00', 'shares' => [$consumer->id => '100.00']],
            ['name' => 'Drink', 'total' => '100.00', 'shares' => [$consumer->id => '100.00']],
            ['name' => 'Sweet', 'total' => '100.00', 'shares' => [$consumer->id => '100.00']],
        ], [$payer->id => '300.00']);
        $items = $purchase->items()->orderBy('id')->get();
        $items[1]->forceFill(['category_id' => $drinks->id])->save();
        $items[2]->forceFill(['category_id' => $sweets->id])->save();
        $this->confirmPurchase($purchase)->assertOk();
        $drinks->forceFill(['is_active' => false])->save();

        $response = $this->getJson('/api/v1/reports/categories');
        $rows = collect($response->json('data.categories'))->keyBy('name');

        $this->assertSame('300.00', $response->json('data.total'));
        $this->assertSame('33.34', $rows['Meals']['percentage']);
        $this->assertSame('33.33', $rows['Drinks']['percentage']);
        $this->assertSame('33.33', $rows['Sweets']['percentage']);
        $this->assertSame('100.00', $rows['Drinks']['amount']);
        $this->assertTrue($meals->id < $drinks->id && $drinks->id < $sweets->id);
        $this->assertSame('100.00', $this->sumPercentages($response->json('data.categories')));
        $this->assertFalse($rows->has($unused->name));

        $january = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'January only']);
        $old = $this->makePurchase($housing, $payer, $january, '15.00', [[
            'name' => 'Old',
            'total' => '15.00',
            'shares' => [$consumer->id => '15.00'],
        ]], [$payer->id => '15.00']);
        $old->forceFill(['purchased_at' => '2026-01-10 09:00:00'])->save();
        $this->confirmPurchase($old)->assertOk();

        $june = $this->getJson('/api/v1/reports/categories?from=2026-12-01&to=2026-12-31');
        $names = collect($june->json('data.categories'))->pluck('name')->all();
        $this->assertNotContains('January only', $names);
        $this->assertContains('Drinks', $names);
    }

    /**
     * @param  list<array{percentage: string}>  $rows
     */
    private function sumPercentages(array $rows): string
    {
        $sum = Money::zero();

        foreach ($rows as $row) {
            $sum = $sum->plus(Money::of($row['percentage']));
        }

        return $sum->amount();
    }
}
