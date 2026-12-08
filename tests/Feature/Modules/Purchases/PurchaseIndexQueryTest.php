<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchasePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class PurchaseIndexQueryTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_the_purchase_index_does_not_load_nested_relations(): void
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        $payers = [$author];

        for ($index = 0; $index < 4; $index++) {
            [, $payers[]] = $this->makeHousingMember($housing);
        }

        $category = Category::factory()->create(['housing_id' => $housing->id]);
        $purchases = Purchase::factory()->count(20)->create([
            'housing_id' => $housing->id,
            'created_by' => $author->id,
        ]);

        foreach ($purchases as $purchase) {
            PurchaseItem::factory()->count(5)->create([
                'purchase_id' => $purchase->id,
                'category_id' => $category->id,
            ]);

            foreach ($payers as $payer) {
                PurchasePayment::factory()->create([
                    'purchase_id' => $purchase->id,
                    'member_id' => $payer->id,
                    'amount' => '1.00',
                ]);
            }
        }

        Sanctum::actingAs($user);
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $response = $this->getJson('/api/v1/purchases');

        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('meta.total', 20);
        $this->assertCount(20, $response->json('data'));
        $this->assertArrayNotHasKey('items', $response->json('data.0'));
        $this->assertArrayNotHasKey('payments', $response->json('data.0'));
        $this->assertArrayNotHasKey('debt_allocations', $response->json('data.0'));
        $this->assertLessThanOrEqual(5, count($queries), implode("\n", $queries));
        $this->assertStringNotContainsString('purchase_items', implode("\n", $queries));
        $this->assertStringNotContainsString('purchase_payments', implode("\n", $queries));
    }

    public function test_include_loads_only_the_requested_relations(): void
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        [, $other] = $this->makeHousingMember($housing);
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        $purchase = Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $author->id,
            'total_amount' => '10.00',
        ]);
        $item = PurchaseItem::factory()->create([
            'purchase_id' => $purchase->id,
            'category_id' => $category->id,
            'product_name' => 'Rice',
            'quantity' => '1.000',
            'unit_price' => '10.00',
        ]);
        $item->participants()->create([
            'member_id' => $other->id,
            'share_amount' => '10.00',
        ]);
        PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'member_id' => $author->id,
            'amount' => '10.00',
        ]);
        Sanctum::actingAs($user);

        $items = $this->getJson('/api/v1/purchases?include=items');
        $this->assertArrayHasKey('items', $items->json('data.0'));
        $this->assertArrayNotHasKey('participants', $items->json('data.0.items.0'));
        $this->assertArrayNotHasKey('payments', $items->json('data.0'));

        $payments = $this->getJson('/api/v1/purchases?include=payments');
        $this->assertArrayHasKey('payments', $payments->json('data.0'));
        $this->assertArrayNotHasKey('items', $payments->json('data.0'));

        $participants = $this->getJson('/api/v1/purchases?include=items.participants');
        $this->assertSame('Rice', $participants->json('data.0.items.0.product_name'));
        $this->assertSame('10.00', $participants->json('data.0.items.0.participants.0.share_amount'));
        $this->assertArrayNotHasKey('payments', $participants->json('data.0'));
    }
}
