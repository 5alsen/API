<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchasePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class PurchaseDraftCrudTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_create_draft_succeeds_with_a_zero_total(): void
    {
        [$user, , $member] = $this->makeAdminHousing();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases', $this->purchasePayload());

        $this->assertSuccessEnvelope($response, 201);
        $response->assertJsonPath('data.title', 'Weekly groceries');
        $response->assertJsonPath('data.total_amount', '0.00');
        $response->assertJsonPath('data.notes', 'Market');
        $response->assertJsonPath('data.status.value', 'draft');
        $this->assertIsString($response->json('data.status.label'));
        $this->assertNotSame('', $response->json('data.status.label'));
        $response->assertJsonPath('data.created_by.id', $member->id);
        $response->assertJsonPath('data.created_by.display_name', $member->display_name);
        $response->assertJsonPath('data.confirmed_by', null);
        $response->assertJsonPath('data.cancelled_by', null);
        $this->assertIsString($response->json('data.total_amount'));
        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', $response->json('data.total_amount'));
    }

    public function test_future_purchased_at_is_rejected(): void
    {
        [$user] = $this->makeAdminHousing();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases', $this->purchasePayload([
            'purchased_at' => now()->addDay()->toDateTimeString(),
        ]));

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
        $response->assertJsonValidationErrors('purchased_at');
    }

    public function test_update_draft_succeeds(): void
    {
        [$user] = $this->makeAdminHousing();
        Sanctum::actingAs($user);
        $created = $this->postJson('/api/v1/purchases', $this->purchasePayload());

        $response = $this->putJson('/api/v1/purchases/'.$created->json('data.id'), $this->purchasePayload([
            'title' => 'Updated title',
            'notes' => null,
        ]));

        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('data.title', 'Updated title');
        $response->assertJsonPath('data.notes', null);
        $response->assertJsonPath('data.total_amount', '0.00');
    }

    public function test_update_confirmed_purchase_is_purchase_not_draft(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        $purchase = Purchase::factory()->confirmed()->create([
            'housing_id' => $housing->id,
            'created_by' => $member->id,
            'title' => 'Locked',
        ]);
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/purchases/'.$purchase->id, $this->purchasePayload([
            'title' => 'Changed',
        ]));

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_draft');
        $this->assertHasMessage($response);
        $this->assertSame('Locked', $purchase->fresh()->title);
    }

    public function test_delete_draft_removes_the_row(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);
        $created = $this->postJson('/api/v1/purchases', $this->purchasePayload());
        $id = $created->json('data.id');
        $item = $this->postJson('/api/v1/purchases/'.$id.'/items', $this->itemPayload($category->id));
        $this->postJson('/api/v1/purchases/'.$id.'/payments', [
            'member_id' => $member->id,
            'amount' => '10.00',
        ])->assertCreated();
        $participant = $this->postJson('/api/v1/purchase-items/'.$item->json('data.id').'/participants', [
            'member_id' => $member->id,
        ]);
        $participant->assertCreated();

        $response = $this->deleteJson('/api/v1/purchases/'.$id);

        $this->assertSuccessEnvelope($response);
        $this->assertNull($response->json('data'));
        $this->assertHasMessage($response);
        $this->assertDatabaseMissing('purchases', ['id' => $id]);
        $this->assertDatabaseMissing('purchase_items', ['id' => $item->json('data.id')]);
        $this->assertDatabaseMissing('purchase_payments', ['purchase_id' => $id]);
        $this->assertSame(0, PurchaseItem::query()->where('purchase_id', $id)->count());
        $this->assertSame(0, PurchasePayment::query()->where('purchase_id', $id)->count());
    }

    public function test_delete_confirmed_purchase_is_purchase_not_draft(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        $purchase = Purchase::factory()->confirmed()->create([
            'housing_id' => $housing->id,
            'created_by' => $member->id,
        ]);
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/v1/purchases/'.$purchase->id);

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_draft');
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
    }

    public function test_index_returns_only_the_callers_housing(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $member->id,
            'title' => 'Local milk',
        ]);
        [, $otherHousing, $otherMember] = $this->makeAdminHousing();
        Purchase::factory()->create([
            'housing_id' => $otherHousing->id,
            'created_by' => $otherMember->id,
            'title' => 'Foreign milk',
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/purchases');

        $this->assertSuccessEnvelope($response);
        $this->assertPaginationMeta($response);
        $response->assertJsonPath('meta.total', 1);
        $response->assertJsonPath('meta.per_page', 20);
        $response->assertJsonPath('data.0.title', 'Local milk');
        $response->assertJsonMissing(['title' => 'Foreign milk']);
        $this->assertArrayNotHasKey('items', $response->json('data.0'));
        $this->assertArrayNotHasKey('payments', $response->json('data.0'));
    }

    public function test_index_filters_work_alone_and_together(): void
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        [, $otherAuthor] = $this->makeHousingMember($housing);
        Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $author->id,
            'title' => 'Milk run',
            'status' => 'draft',
            'purchased_at' => '2026-12-02 09:00:00',
        ]);
        Purchase::factory()->confirmed()->create([
            'housing_id' => $housing->id,
            'created_by' => $author->id,
            'title' => 'Milk confirmed',
            'purchased_at' => '2026-11-01 09:00:00',
        ]);
        Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $otherAuthor->id,
            'title' => 'Bread run',
            'purchased_at' => '2026-12-03 09:00:00',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/purchases?status=draft')
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/purchases?created_by='.$author->id)
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/purchases?from=2026-12-01&to=2026-12-31')
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/purchases?search=Milk')
            ->assertJsonPath('meta.total', 2);

        $combined = $this->getJson('/api/v1/purchases?status=draft&created_by='.$author->id.'&from=2026-12-01&to=2026-12-31&search=Milk');

        $this->assertSuccessEnvelope($combined);
        $this->assertPaginationMeta($combined);
        $combined->assertJsonPath('meta.total', 1);
        $combined->assertJsonPath('data.0.title', 'Milk run');
    }

    public function test_show_loads_items_and_successful_responses_use_the_envelope(): void
    {
        [$user] = $this->makeAdminHousing();
        Sanctum::actingAs($user);
        $created = $this->postJson('/api/v1/purchases', $this->purchasePayload());
        $this->assertSuccessEnvelope($created, 201);
        $this->assertNull($created->json('meta'));

        $shown = $this->getJson('/api/v1/purchases/'.$created->json('data.id').'?include=items');
        $this->assertSuccessEnvelope($shown);
        $shown->assertJsonPath('data.items', []);
        $shown->assertJsonPath('data.payments', []);

        $listed = $this->getJson('/api/v1/purchases?include=items,payments');
        $this->assertSuccessEnvelope($listed);
        $this->assertSame([], $listed->json('data.0.items'));
        $this->assertSame([], $listed->json('data.0.payments'));
    }
}
