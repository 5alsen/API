<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

/**
 * SQLite ignores SELECT ... FOR UPDATE, so this test runs the two requests
 * one after the other. On MySQL, lockForUpdate() inside the confirm/cancel
 * transaction serializes a true race the same way: the second request sees
 * the status written by the first and returns 422.
 */
class PurchaseConcurrencyTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_a_second_confirm_does_not_allocate_again(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '10.00', [[
            'name' => 'Once',
            'total' => '10.00',
            'shares' => [$m2->id => '10.00'],
        ]], [$m1->id => '10.00']);

        $this->confirmPurchase($purchase)->assertOk();
        $second = $this->confirmPurchase($purchase);

        $this->assertErrorEnvelope($second, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_draft');
        $this->assertSame('Only draft purchases can be confirmed.', $second->json('message'));
        $this->assertSame(1, PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count());
    }

    public function test_a_second_cancel_is_rejected(): void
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
            'cancellation_reason' => 'First and only cancellation.',
        ])->assertOk();
        $rows = PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count();

        $second = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'This second cancel must fail.',
        ]);

        $this->assertErrorEnvelope($second, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_confirmed');
        $this->assertSame($rows, PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count());
    }
}
