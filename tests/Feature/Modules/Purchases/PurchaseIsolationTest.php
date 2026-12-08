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

class PurchaseIsolationTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_cross_housing_purchase_routes_are_not_found(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        [, $otherHousing, $otherMember] = $this->makeAdminHousing();
        $otherCategory = Category::factory()->create(['housing_id' => $otherHousing->id]);
        $foreign = Purchase::factory()->create([
            'housing_id' => $otherHousing->id,
            'created_by' => $otherMember->id,
            'title' => 'Foreign purchase',
        ]);
        $foreignItem = PurchaseItem::factory()->create([
            'purchase_id' => $foreign->id,
            'category_id' => $otherCategory->id,
        ]);
        $foreignPayment = PurchasePayment::factory()->create([
            'purchase_id' => $foreign->id,
            'member_id' => $otherMember->id,
            'amount' => '5.00',
        ]);
        $foreignParticipant = PurchaseItemParticipant::factory()->create([
            'purchase_item_id' => $foreignItem->id,
            'member_id' => $otherMember->id,
            'share_amount' => '10.00',
        ]);
        Sanctum::actingAs($user);
        $ownId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');
        $ownItem = $this->postJson('/api/v1/purchases/'.$ownId.'/items', $this->itemPayload($category->id))->json('data.id');

        foreach ([
            $this->getJson('/api/v1/purchases/'.$foreign->id),
            $this->putJson('/api/v1/purchases/'.$foreign->id, $this->purchasePayload()),
            $this->deleteJson('/api/v1/purchases/'.$foreign->id),
            $this->postJson('/api/v1/purchases/'.$foreign->id.'/items', $this->itemPayload($category->id)),
            $this->putJson('/api/v1/purchases/'.$ownId.'/items/'.$foreignItem->id, $this->itemPayload($category->id)),
            $this->deleteJson('/api/v1/purchases/'.$ownId.'/items/'.$foreignItem->id),
            $this->getJson('/api/v1/purchases/'.$foreign->id.'/payments'),
            $this->postJson('/api/v1/purchases/'.$foreign->id.'/payments', [
                'member_id' => $member->id,
                'amount' => '1.00',
            ]),
            $this->putJson('/api/v1/purchases/'.$ownId.'/payments/'.$foreignPayment->id, [
                'member_id' => $member->id,
                'amount' => '1.00',
            ]),
            $this->getJson('/api/v1/purchase-items/'.$foreignItem->id.'/participants'),
            $this->postJson('/api/v1/purchase-items/'.$foreignItem->id.'/participants', [
                'member_id' => $member->id,
            ]),
            $this->putJson('/api/v1/purchase-items/'.$ownItem.'/participants/'.$foreignParticipant->id, [
                'member_id' => $member->id,
                'share_amount' => '10.00',
            ]),
        ] as $response) {
            $this->assertErrorEnvelope($response, 404, 'NOT_FOUND');
            $this->assertSame('Not found.', $response->json('message'));
        }
    }

    public function test_a_payment_cannot_reference_a_member_from_another_housing(): void
    {
        [$user] = $this->makeAdminHousing();
        [, , $foreignMember] = $this->makeAdminHousing();
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        $response = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $foreignMember->id,
            'amount' => '3.00',
        ]);

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
        $response->assertJsonValidationErrors('member_id');
    }
}
