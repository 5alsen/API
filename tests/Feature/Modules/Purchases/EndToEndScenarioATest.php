<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class EndToEndScenarioATest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_scenario_a_confirms_the_locked_debts(): void
    {
        [$admin, $housing, $ahmed] = $this->makeAdminHousing(['name' => 'Ahmed']);
        [, $mohamed] = $this->makeHousingMember($housing, userAttributes: ['name' => 'Mohamed']);
        [, $ali] = $this->makeHousingMember($housing, userAttributes: ['name' => 'Ali']);
        [, $mahmoud] = $this->makeHousingMember($housing, userAttributes: ['name' => 'Mahmoud']);
        $meals = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Meals']);
        $drinks = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Drinks']);
        $sweets = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Sweets']);
        \Laravel\Sanctum\Sanctum::actingAs($admin);

        $created = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'Friday']));
        $created->assertCreated();
        $purchaseId = $created->json('data.id');

        $meal = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($meals->id, [
            'product_name' => 'Meal',
            'quantity' => '1.000',
            'unit_price' => '100.00',
        ]))->assertCreated()->json('data.id');
        $drink = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($drinks->id, [
            'product_name' => 'Drinks',
            'quantity' => '1.000',
            'unit_price' => '100.00',
        ]))->assertCreated()->json('data.id');
        $sweet = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($sweets->id, [
            'product_name' => 'Sweets',
            'quantity' => '1.000',
            'unit_price' => '100.00',
        ]))->assertCreated()->json('data.id');

        $this->postJson('/api/v1/purchase-items/'.$meal.'/participants', ['member_id' => $ahmed->id])->assertCreated();
        $this->postJson('/api/v1/purchase-items/'.$meal.'/participants', ['member_id' => $mohamed->id])->assertCreated();
        $this->postJson('/api/v1/purchase-items/'.$drink.'/participants', ['member_id' => $mohamed->id])->assertCreated();
        $this->postJson('/api/v1/purchase-items/'.$drink.'/participants', ['member_id' => $ali->id])->assertCreated();
        $this->postJson('/api/v1/purchase-items/'.$sweet.'/participants', ['member_id' => $ahmed->id])->assertCreated();
        $this->postJson('/api/v1/purchase-items/'.$sweet.'/participants', ['member_id' => $mohamed->id])->assertCreated();
        $this->postJson('/api/v1/purchase-items/'.$sweet.'/participants', ['member_id' => $mahmoud->id])->assertCreated();

        $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', ['member_id' => $ahmed->id, 'amount' => '100.00'])->assertCreated();
        $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', ['member_id' => $mohamed->id, 'amount' => '150.00'])->assertCreated();
        $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', ['member_id' => $ali->id, 'amount' => '50.00'])->assertCreated();

        $response = $this->postJson('/api/v1/purchases/'.$purchaseId.'/confirm');

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Purchase confirmed.', $response->json('message'));
        $response->assertJsonPath('data.status.value', 'confirmed');
        $response->assertJsonPath('data.total_amount', '300.00');

        $rows = PurchaseDebtAllocation::query()->with(['debtor', 'creditor'])->where('purchase_id', $purchaseId)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame($mahmoud->id, $rows[0]->debtor_member_id);
        $this->assertSame($ahmed->id, $rows[0]->creditor_member_id);
        $this->assertSame('16.66', (string) $rows[0]->amount);
        $this->assertSame($mahmoud->id, $rows[1]->debtor_member_id);
        $this->assertSame($mohamed->id, $rows[1]->creditor_member_id);
        $this->assertSame('16.67', (string) $rows[1]->amount);

        $sum = Money::zero();
        foreach ($rows as $row) {
            $sum = $sum->plus(Money::of((string) $row->amount));
        }
        $this->assertSame(0, Money::compare($sum, '33.33'));
    }
}
