<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use App\Modules\Purchases\Models\PurchasePayment;
use App\Shared\Enums\HousingRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class PurchaseCancellationTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_cancelling_a_confirmed_purchase_keeps_the_ledger_rows(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '40.00', [[
            'name' => 'Taxi',
            'total' => '40.00',
            'shares' => [$m2->id => '40.00'],
        ]], [$m1->id => '40.00']);
        $this->confirmPurchase($purchase)->assertOk();
        $before = PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count();
        $items = PurchaseItem::query()->where('purchase_id', $purchase->id)->count();
        $payments = PurchasePayment::query()->where('purchase_id', $purchase->id)->count();
        $participants = PurchaseItemParticipant::query()
            ->whereIn('purchase_item_id', $purchase->items()->pluck('id'))
            ->count();

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'Entered the wrong shop receipt.',
        ]);

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Purchase cancelled.', $response->json('message'));
        $response->assertJsonPath('data.status.value', 'cancelled');
        $response->assertJsonPath('data.cancelled_by.id', $m1->id);
        $response->assertJsonPath('data.cancellation_reason', 'Entered the wrong shop receipt.');
        $this->assertNotNull($response->json('data.cancelled_at'));
        $this->assertSame(PurchaseStatus::Cancelled, $purchase->fresh()->status);
        $this->assertSame($before, PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count());
        $this->assertSame($items, PurchaseItem::query()->where('purchase_id', $purchase->id)->count());
        $this->assertSame($payments, PurchasePayment::query()->where('purchase_id', $purchase->id)->count());
        $this->assertSame($participants, PurchaseItemParticipant::query()->whereIn('purchase_item_id', $purchase->items()->pluck('id'))->count());
        $this->assertSame(1, $before);
    }

    public function test_a_draft_cannot_be_cancelled(): void
    {
        [, $housing, $members, $category] = $this->household(1);
        $purchase = $this->makePurchase($housing, $members[0], $category, '10.00', [[
            'name' => 'Draft',
            'total' => '10.00',
            'shares' => [$members[0]->id => '10.00'],
        ]], [$members[0]->id => '10.00']);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'This draft should stay a draft.',
        ]);

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_confirmed');
        $this->assertSame('Only confirmed purchases can be cancelled.', $response->json('message'));
    }

    public function test_an_already_cancelled_purchase_cannot_be_cancelled_again(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '10.00', [[
            'name' => 'Once',
            'total' => '10.00',
            'shares' => [$m2->id => '10.00'],
        ]], [$m1->id => '10.00']);
        $this->confirmPurchase($purchase)->assertOk();
        $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'First cancellation reason.',
        ])->assertOk();

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'Second cancellation attempt.',
        ]);

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_confirmed');
        $this->assertSame(1, PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count());
    }

    public function test_cancellation_reason_is_required_and_at_least_ten_characters(): void
    {
        [, $housing, $members] = $this->household(1);
        $purchase = \App\Modules\Purchases\Models\Purchase::factory()->confirmed()->create([
            'housing_id' => $housing->id,
            'created_by' => $members[0]->id,
        ]);

        $missing = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', []);
        $this->assertErrorEnvelope($missing, 422, 'VALIDATION_ERROR');
        $missing->assertJsonValidationErrors('cancellation_reason');

        $short = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'too short',
        ]);
        $this->assertErrorEnvelope($short, 422, 'VALIDATION_ERROR');
        $short->assertJsonValidationErrors('cancellation_reason');
    }

    public function test_a_non_admin_cannot_cancel(): void
    {
        [$admin, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '10.00', [[
            'name' => 'Member',
            'total' => '10.00',
            'shares' => [$m2->id => '10.00'],
        ]], [$m1->id => '10.00']);
        $this->confirmPurchase($purchase)->assertOk();
        [$memberUser] = $this->makeHousingMember($housing, HousingRole::Member);
        Sanctum::actingAs($memberUser);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'A member tried to cancel this.',
        ]);

        $this->assertErrorEnvelope($response, 403, 'FORBIDDEN');
        $this->assertSame(PurchaseStatus::Confirmed, $purchase->fresh()->status);
        $this->assertNotNull($admin->id);
    }

    public function test_an_admin_of_another_housing_cannot_cancel(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '10.00', [[
            'name' => 'Foreign',
            'total' => '10.00',
            'shares' => [$m2->id => '10.00'],
        ]], [$m1->id => '10.00']);
        $this->confirmPurchase($purchase)->assertOk();
        [$otherAdmin] = $this->makeAdminHousing();
        Sanctum::actingAs($otherAdmin);

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'Another housing admin tried.',
        ]);

        $this->assertErrorEnvelope($response, 404, 'NOT_FOUND');
        $this->assertSame('Not found.', $response->json('message'));
    }

    public function test_an_inactive_admin_cannot_cancel(): void
    {
        [$admin, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '10.00', [[
            'name' => 'Inactive',
            'total' => '10.00',
            'shares' => [$m2->id => '10.00'],
        ]], [$m1->id => '10.00']);
        $this->confirmPurchase($purchase)->assertOk();
        $admin->forceFill(['is_active' => false])->save();
        Sanctum::actingAs($admin->fresh());

        $response = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'Inactive admin should be blocked.',
        ]);

        $this->assertErrorEnvelope($response, 403, 'FORBIDDEN', 'inactive_account');
    }

    public function test_a_guest_cannot_cancel(): void
    {
        $response = $this->postJson('/api/v1/purchases/1/cancel', [
            'cancellation_reason' => 'No token was sent with this request.',
        ]);

        $this->assertErrorEnvelope($response, 401, 'UNAUTHENTICATED');
    }
}
