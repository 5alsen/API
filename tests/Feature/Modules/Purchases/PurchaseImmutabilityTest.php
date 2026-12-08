<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use App\Modules\Purchases\Models\PurchasePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class PurchaseImmutabilityTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_confirmed_and_cancelled_purchases_reject_every_mutation(): void
    {
        foreach (['confirmed', 'cancelled'] as $state) {
            [$user, $housing, $author] = $this->makeAdminHousing();
            [, $other] = $this->makeHousingMember($housing);
            [, $extra] = $this->makeHousingMember($housing);
            $category = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Groceries '.$state]);
            $purchase = Purchase::factory()->{$state}()->create([
                'housing_id' => $housing->id,
                'created_by' => $author->id,
                'total_amount' => '10.00',
                'title' => 'Sealed '.$state,
            ]);
            $item = PurchaseItem::factory()->create([
                'purchase_id' => $purchase->id,
                'category_id' => $category->id,
                'product_name' => 'Rice',
                'quantity' => '1.000',
                'unit_price' => '10.00',
            ]);
            $participant = PurchaseItemParticipant::factory()->create([
                'purchase_item_id' => $item->id,
                'member_id' => $author->id,
                'share_amount' => '10.00',
            ]);
            $payment = PurchasePayment::factory()->create([
                'purchase_id' => $purchase->id,
                'member_id' => $other->id,
                'amount' => '10.00',
            ]);
            Sanctum::actingAs($user);

            $requests = [
                $this->postJson('/api/v1/purchases/'.$purchase->id.'/items', $this->itemPayload($category->id)),
                $this->putJson('/api/v1/purchases/'.$purchase->id.'/items/'.$item->id, $this->itemPayload($category->id, [
                    'quantity' => '2.000',
                ])),
                $this->deleteJson('/api/v1/purchases/'.$purchase->id.'/items/'.$item->id),
                $this->postJson('/api/v1/purchases/'.$purchase->id.'/payments', [
                    'member_id' => $extra->id,
                    'amount' => '1.00',
                ]),
                $this->putJson('/api/v1/purchases/'.$purchase->id.'/payments/'.$payment->id, [
                    'member_id' => $other->id,
                    'amount' => '8.00',
                ]),
                $this->deleteJson('/api/v1/purchases/'.$purchase->id.'/payments/'.$payment->id),
                $this->postJson('/api/v1/purchase-items/'.$item->id.'/participants', [
                    'member_id' => $extra->id,
                ]),
                $this->putJson('/api/v1/purchase-items/'.$item->id.'/participants/'.$participant->id, [
                    'member_id' => $author->id,
                    'share_amount' => '10.00',
                ]),
                $this->deleteJson('/api/v1/purchase-items/'.$item->id.'/participants/'.$participant->id),
                $this->putJson('/api/v1/purchases/'.$purchase->id, $this->purchasePayload(['title' => 'Changed '.$state])),
                $this->deleteJson('/api/v1/purchases/'.$purchase->id),
            ];

            foreach ($requests as $response) {
                $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_draft');
                $this->assertSame('Only draft purchases can be changed.', $response->json('message'));
            }

            $this->assertSame('Sealed '.$state, $purchase->fresh()->title);
            $this->assertSame('10.00', $item->fresh()->total_price);
            $this->assertSame('10.00', $payment->fresh()->amount);
            $this->assertNotNull($participant->fresh());
        }
    }
}
