<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class PurchaseConfirmationHappyPathTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_confirming_example_one_writes_the_locked_rows(): void
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [
            [
                'name' => 'Groceries',
                'total' => '300.00',
                'shares' => [
                    $m1->id => '100.00',
                    $m2->id => '100.00',
                    $m4->id => '100.00',
                ],
            ],
        ], [
            $m1->id => '100.00',
            $m2->id => '150.00',
            $m3->id => '50.00',
        ]);

        $response = $this->confirmPurchase($purchase);

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Purchase confirmed.', $response->json('message'));
        $response->assertJsonPath('data.status.value', 'confirmed');
        $response->assertJsonPath('data.confirmed_by.id', $m1->id);
        $this->assertNotNull($response->json('data.confirmed_at'));
        $this->assertCount(2, $response->json('data.debt_allocations'));
        $response->assertJsonPath('data.debt_allocations.0.debtor.id', $m4->id);
        $response->assertJsonPath('data.debt_allocations.0.creditor.id', $m2->id);
        $response->assertJsonPath('data.debt_allocations.0.amount', '50.00');
        $response->assertJsonPath('data.debt_allocations.1.creditor.id', $m3->id);
        $response->assertJsonPath('data.debt_allocations.1.amount', '50.00');
        $this->assertSame(PurchaseStatus::Confirmed, $purchase->fresh()->status);
        $this->assertSame($m1->id, $purchase->fresh()->confirmed_by);
        $this->assertSame([
            ['debtor' => $m4->id, 'creditor' => $m2->id, 'amount' => '50.00'],
            ['debtor' => $m4->id, 'creditor' => $m3->id, 'amount' => '50.00'],
        ], $this->allocationRows($purchase));

        $shown = $this->getJson('/api/v1/purchases/'.$purchase->id.'?include=allocations');
        $this->assertSuccessEnvelope($shown);
        $shown->assertJsonPath('data.debt_allocations.0.amount', '50.00');
        $shown->assertJsonPath('data.debt_allocations.1.amount', '50.00');
        $this->assertSame(2, PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count());
    }
}
