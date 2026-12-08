<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class PurchaseConfirmationValidationTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_confirming_a_non_draft_is_purchase_not_draft(): void
    {
        [$user, $purchase] = $this->validDraft();
        $purchase->forceFill(['status' => 'confirmed', 'confirmed_at' => now()])->save();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_draft');
        $this->assertSame('Only draft purchases can be confirmed.', $response->json('message'));
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_confirming_an_empty_purchase_is_purchase_empty(): void
    {
        [$user, $purchase] = $this->validDraft();
        $itemIds = $purchase->items()->pluck('id');
        \App\Modules\Purchases\Models\PurchaseItemParticipant::query()->whereIn('purchase_item_id', $itemIds)->delete();
        $purchase->items()->delete();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_empty');
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_a_tampered_item_total_is_item_total_mismatch(): void
    {
        [$user, $purchase] = $this->validDraft();
        $purchase->items()->first()->forceFill(['total_price' => '90.00'])->save();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'item_total_mismatch');
        $this->assertSame('Item "Rice" total does not match quantity × unit price.', $response->json('message'));
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_a_tampered_purchase_total_is_total_mismatch(): void
    {
        [$user, $purchase] = $this->validDraft();
        $purchase->forceFill(['total_amount' => '90.00'])->save();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'total_mismatch');
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_an_item_without_participants_is_rejected(): void
    {
        [$user, $purchase] = $this->validDraft();
        $purchase->items()->first()->participants()->delete();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'item_without_participants');
        $this->assertSame('Item "Rice" has no participants.', $response->json('message'));
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_tampered_shares_are_shares_mismatch(): void
    {
        [$user, $purchase] = $this->validDraft();
        $purchase->items()->first()->participants()->update(['share_amount' => '40.00']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'shares_mismatch');
        $this->assertSame('Item "Rice" participant shares do not add up to the item total.', $response->json('message'));
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_a_purchase_without_payments_is_rejected(): void
    {
        [$user, $purchase] = $this->validDraft();
        $purchase->payments()->delete();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_without_payments');
        $this->assertSame('A purchase must have at least one contributor.', $response->json('message'));
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_tampered_payments_are_payments_mismatch(): void
    {
        [$user, $purchase] = $this->validDraft();
        $purchase->payments()->update(['amount' => '40.00']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'payments_mismatch');
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_a_contributor_from_another_housing_is_rejected(): void
    {
        [$user, $purchase] = $this->validDraft();
        [, , $foreign] = $this->makeAdminHousing();
        $purchase->payments()->update(['member_id' => $foreign->id]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'cross_housing_member');
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
    }

    public function test_an_inactive_contributor_is_rejected(): void
    {
        [$user, $housing, $purchase] = $this->validDraftWithHousing();
        [, $payer] = $this->makeHousingMember($housing);
        $purchase->payments()->update(['member_id' => $payer->id]);
        $payer->update(['status' => MemberStatus::Inactive]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'inactive_member_in_purchase');
        $this->assertSame('All members must be active.', $response->json('message'));
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
        $this->assertInstanceOf(HousingMember::class, $payer->fresh());
    }

    /**
     * @return array{0: \App\Models\User, 1: Purchase}
     */
    private function validDraft(): array
    {
        [$user, , $purchase] = $this->validDraftWithHousing();

        return [$user, $purchase];
    }

    /**
     * @return array{0: \App\Models\User, 1: \App\Modules\Housing\Models\Housing, 2: Purchase}
     */
    private function validDraftWithHousing(): array
    {
        [$user, $housing, $admin] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        $purchase = Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $admin->id,
            'total_amount' => '100.00',
            'title' => 'Valid draft',
            'purchased_at' => '2026-12-01 10:00:00',
        ]);
        $item = PurchaseItem::factory()->create([
            'purchase_id' => $purchase->id,
            'category_id' => $category->id,
            'product_name' => 'Rice',
            'quantity' => '1.000',
            'unit_price' => '100.00',
        ]);
        $item->participants()->create([
            'member_id' => $admin->id,
            'share_amount' => '100.00',
        ]);
        $purchase->payments()->create([
            'member_id' => $admin->id,
            'amount' => '100.00',
        ]);

        return [$user, $housing, $purchase];
    }
}
