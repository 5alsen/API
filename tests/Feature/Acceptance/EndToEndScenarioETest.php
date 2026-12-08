<?php

namespace Tests\Feature\Acceptance;

use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

/**
 * A member who has left cannot open a new purchase. Confirmed history stays.
 */
class EndToEndScenarioETest extends TestCase
{
    use CreatesScenarioA;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_leaving_blocks_new_purchases_and_keeps_confirmed_history(): void
    {
        $scenario = $this->scenarioA();
        $purchaseId = $scenario['purchase']->id;

        $status = $this->patchJson('/api/v1/members/'.$scenario['mahmoud']->id.'/status', [
            'status' => 'left',
        ]);
        $this->assertSuccessEnvelope($status);
        $this->assertSame('left', $status->json('data.status'));
        $this->assertNotNull($status->json('data.left_at'));

        $history = $this->getJson('/api/v1/purchases/'.$purchaseId);
        $this->assertSuccessEnvelope($history);
        $this->assertSame('confirmed', $history->json('data.status.value'));
        $this->assertSame('300.00', $history->json('data.total_amount'));

        $rows = PurchaseDebtAllocation::query()->where('purchase_id', $purchaseId)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame('16.66', (string) $rows[0]->amount);
        $this->assertSame('16.67', (string) $rows[1]->amount);
        $this->assertSame('confirmed', Purchase::query()->findOrFail($purchaseId)->status->value);

        $profile = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/financial-profile');
        $this->assertSuccessEnvelope($profile);
        $this->assertSame('left', $profile->json('data.status'));
        $this->assertSame('0.00', $profile->json('data.total_paid'));
        $this->assertSame('33.33', $profile->json('data.total_consumed'));
        $this->assertSame('-33.33', $profile->json('data.net_balance'));
        $this->assertSame('33.33', $profile->json('data.total_payables'));
        $this->assertSame('0.00', $profile->json('data.total_receivables'));

        $debts = $this->getJson('/api/v1/finance/debts');
        $this->assertSame(2, $debts->json('meta.total'));
        $this->assertSame('16.66', $debts->json('data.0.amount'));
        $this->assertSame('16.67', $debts->json('data.1.amount'));

        $mahmoudUser = $scenario['mahmoud']->user;
        Sanctum::actingAs($mahmoudUser);
        $blocked = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'After leaving']));
        $this->assertErrorEnvelope($blocked, 403, 'FORBIDDEN', 'housing_forbidden');

        Sanctum::actingAs($scenario['admin']);
        $draft = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'Next week']));
        $this->assertSuccessEnvelope($draft, 201);
        $item = $this->postJson('/api/v1/purchases/'.$draft->json('data.id').'/items', $this->itemPayload(
            (int) $scenario['purchase']->items()->value('category_id'),
            ['product_name' => 'Bread', 'quantity' => '1.000', 'unit_price' => '10.00'],
        ));
        $this->assertSuccessEnvelope($item, 201);
        $participant = $this->postJson('/api/v1/purchase-items/'.$item->json('data.id').'/participants', [
            'member_id' => $scenario['mahmoud']->id,
        ]);
        $this->assertErrorEnvelope($participant, 422, 'VALIDATION_ERROR');

        $this->assertSame(1, Purchase::query()->where('status', 'confirmed')->count());
        $this->assertSame(2, PurchaseDebtAllocation::query()->where('purchase_id', $purchaseId)->count());
    }
}
