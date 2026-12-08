<?php

namespace Tests\Feature\Modules\Settlements;

use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Settlements\Models\Settlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

/**
 * Cancelling the purchase after a confirmed settlement removes the allocation
 * and leaves the settlement in place. Outstanding is clamped to 0.00.
 */
class EndToEndScenarioDTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_a_cancelled_purchase_does_not_make_outstanding_negative(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $cancel = $this->postJson('/api/v1/purchases/'.$scenario['purchase']->id.'/cancel', [
            'cancellation_reason' => 'The purchase was voided after Mahmoud had paid Ahmed.',
        ]);
        $this->assertSuccessEnvelope($cancel);

        Log::spy();
        $outstanding = app(DebtCalculationService::class)->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']);
        $this->assertSame('0.00', $outstanding);
        Log::shouldHaveReceived('warning')->atLeast()->once();

        $debts = $this->getJson('/api/v1/finance/debts');
        $this->assertSuccessEnvelope($debts);
        $this->assertTrue($debts->json('success'));
        $this->assertSame(0, $debts->json('meta.total'));
        $this->assertSame('confirmed', Settlement::query()->findOrFail($id)->status->value);
    }
}
