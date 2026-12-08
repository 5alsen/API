<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class PurchaseItemCrudTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_item_total_is_quantity_times_unit_price(): void
    {
        [$user, $housing] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Groceries']);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        $response = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'quantity' => '2.5',
            'unit_price' => '40.00',
            'product_name' => 'Oil',
        ]));

        $this->assertSuccessEnvelope($response, 201);
        $response->assertJsonPath('data.quantity', '2.500');
        $response->assertJsonPath('data.unit_price', '40.00');
        $response->assertJsonPath('data.total_price', '100.00');
        $response->assertJsonPath('data.category.id', $category->id);
        $response->assertJsonPath('data.category.name', 'Groceries');
        $this->assertArrayNotHasKey('housing_id', $response->json('data.category'));

        $this->getJson('/api/v1/purchases/'.$purchaseId)
            ->assertJsonPath('data.total_amount', '100.00');
    }

    public function test_line_total_rounds_half_away_from_zero(): void
    {
        [$user, $housing] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        $response = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'quantity' => '11.111',
            'unit_price' => '3.00',
        ]));

        $response->assertJsonPath('data.total_price', '33.33');
    }

    public function test_purchase_total_tracks_item_changes(): void
    {
        [$user, $housing] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        $first = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'quantity' => '2.000',
            'unit_price' => '10.00',
        ]));
        $second = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'product_name' => 'Beans',
            'quantity' => '1.000',
            'unit_price' => '5.50',
        ]));

        $this->getJson('/api/v1/purchases/'.$purchaseId)->assertJsonPath('data.total_amount', '25.50');

        $updated = $this->putJson('/api/v1/purchases/'.$purchaseId.'/items/'.$first->json('data.id'), $this->itemPayload($category->id, [
            'quantity' => '3.000',
            'unit_price' => '10.00',
        ]));
        $updated->assertJsonPath('data.total_price', '30.00');
        $this->getJson('/api/v1/purchases/'.$purchaseId)->assertJsonPath('data.total_amount', '35.50');

        $deleted = $this->deleteJson('/api/v1/purchases/'.$purchaseId.'/items/'.$second->json('data.id'));
        $this->assertSuccessEnvelope($deleted);
        $this->assertNull($deleted->json('data'));
        $this->assertHasMessage($deleted);
        $this->getJson('/api/v1/purchases/'.$purchaseId)->assertJsonPath('data.total_amount', '30.00');
        $this->assertDatabaseMissing('purchase_items', ['id' => $second->json('data.id')]);
    }

    public function test_inactive_or_foreign_category_is_rejected(): void
    {
        [$user, $housing] = $this->makeAdminHousing();
        $inactive = Category::factory()->inactive()->create(['housing_id' => $housing->id]);
        [, $otherHousing] = $this->makeAdminHousing();
        $foreign = Category::factory()->create(['housing_id' => $otherHousing->id]);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        $inactiveResponse = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($inactive->id));
        $this->assertErrorEnvelope($inactiveResponse, 422, 'VALIDATION_ERROR');
        $inactiveResponse->assertJsonValidationErrors('category_id');

        $foreignResponse = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($foreign->id));
        $this->assertErrorEnvelope($foreignResponse, 422, 'VALIDATION_ERROR');
        $foreignResponse->assertJsonValidationErrors('category_id');
    }

    public function test_non_positive_quantity_or_price_is_rejected(): void
    {
        [$user, $housing] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        foreach ([['quantity' => '0'], ['quantity' => '-1'], ['unit_price' => '0'], ['unit_price' => '-1.00']] as $override) {
            $response = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, $override));
            $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
        }
    }

    public function test_delete_item_on_confirmed_purchase_is_purchase_not_draft(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        $purchase = Purchase::factory()->confirmed()->create([
            'housing_id' => $housing->id,
            'created_by' => $member->id,
        ]);
        $item = PurchaseItem::factory()->create([
            'purchase_id' => $purchase->id,
            'category_id' => $category->id,
        ]);
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/v1/purchases/'.$purchase->id.'/items/'.$item->id);

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_draft');
        $this->assertDatabaseHas('purchase_items', ['id' => $item->id]);
    }
}
