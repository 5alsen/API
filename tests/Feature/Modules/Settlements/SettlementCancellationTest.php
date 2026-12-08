<?php

namespace Tests\Feature\Modules\Settlements;

use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\MemberFinancialProfileService;
use App\Modules\Purchases\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementCancellationTest extends TestCase
{
    use ConfirmsPurchases;
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_cancelling_pending_has_no_financial_effect(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '8.00'))->json('data.id');

        $response = $this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'Created against the wrong day.',
        ]);

        $this->assertSuccessEnvelope($response);
        $this->assertSame('cancelled', $response->json('data.status.value'));
        $this->assertSame('16.66', app(DebtCalculationService::class)->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']));
        $this->assertSame('0.00', $this->sumNets(app(BalanceCalculationService::class)->balancesForHousing($scenario['housing'])));
    }

    public function test_cancelling_a_confirmed_settlement_restores_the_debt(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $response = $this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'The cash was returned the same day.',
        ]);
        $this->assertSuccessEnvelope($response);
        $this->assertSame('Settlement cancelled.', $response->json('message'));
        $this->assertSame('cancelled', $response->json('data.status.value'));
        $this->assertSame('The cash was returned the same day.', $response->json('data.cancellation_reason'));
        $this->assertSame('16.66', app(DebtCalculationService::class)->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']));
        $this->assertSame('16.66', app(MemberFinancialProfileService::class)->profile($scenario['ahmed']->fresh())->totalReceivables);
        $this->assertSame('0.00', $this->sumNets(app(BalanceCalculationService::class)->balancesForHousing($scenario['housing'])));

        $again = $this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'Cancelling a second time must fail.',
        ]);
        $this->assertErrorEnvelope($again, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_not_cancellable');
    }

    public function test_who_may_cancel_and_the_reason_is_required(): void
    {
        $scenario = $this->scenarioA();
        $this->actAsMember($scenario['mahmoud']);
        $pending = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '4.00'))->json('data.id');
        $short = $this->postJson('/api/v1/settlements/'.$pending.'/cancel', ['cancellation_reason' => 'too short']);
        $this->assertErrorEnvelope($short, 422, 'VALIDATION_ERROR');
        $own = $this->postJson('/api/v1/settlements/'.$pending.'/cancel', [
            'cancellation_reason' => 'The payer is withdrawing this pending row.',
        ]);
        $this->assertSuccessEnvelope($own);

        $this->actAsMember($scenario['ahmed']);
        $confirmed = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$confirmed.'/confirm')->assertOk();
        $this->actAsMember($scenario['mahmoud']);
        $denied = $this->postJson('/api/v1/settlements/'.$confirmed.'/cancel', [
            'cancellation_reason' => 'A member cannot undo a confirmed payment.',
        ]);
        $this->assertErrorEnvelope($denied, 403, 'FORBIDDEN');
    }

    public function test_a_cancelled_settlement_does_not_reduce_a_later_purchase(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();
        $this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'Reversed before the next purchase.',
        ])->assertOk();

        $categoryId = $scenario['purchase']->items()->value('category_id');
        $category = \App\Modules\Categories\Models\Category::query()->findOrFail($categoryId);
        $extra = $this->makePurchase($scenario['housing'], $scenario['ahmed'], $category, '5.00', [[
            'name' => 'Later',
            'total' => '5.00',
            'shares' => [$scenario['mahmoud']->id => '5.00'],
        ]], [$scenario['ahmed']->id => '5.00']);
        app(PurchaseService::class)->confirm($extra, $scenario['ahmed']);

        $this->assertSame('21.66', app(DebtCalculationService::class)->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']));
    }
}
