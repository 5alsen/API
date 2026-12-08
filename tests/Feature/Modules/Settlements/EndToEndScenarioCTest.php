<?php

namespace Tests\Feature\Modules\Settlements;

use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class EndToEndScenarioCTest extends TestCase
{
    use ConfirmsPurchases;
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_partial_payments_close_one_direction_and_leave_the_other(): void
    {
        $scenario = $this->scenarioA();
        $debts = app(DebtCalculationService::class);
        $sequence = ['start' => $debts->outstandingBetween($scenario['mahmoud'], $scenario['ahmed'])];

        $first = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '8.00'));
        $this->assertSuccessEnvelope($first, 201);
        $this->postJson('/api/v1/settlements/'.$first->json('data.id').'/confirm')->assertOk();
        $sequence['after_8'] = $debts->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']);

        $second = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '8.66'));
        $this->assertSuccessEnvelope($second, 201);
        $this->postJson('/api/v1/settlements/'.$second->json('data.id').'/confirm')->assertOk();
        $sequence['after_8_66'] = $debts->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']);
        $sequence['still_owes_mohamed'] = $debts->outstandingBetween($scenario['mahmoud'], $scenario['mohamed']);
        $this->assertSame('16.66', $sequence['start']);
        $this->assertSame('8.66', $sequence['after_8']);
        $this->assertSame('0.00', $sequence['after_8_66']);
        $this->assertSame('16.67', $sequence['still_owes_mohamed']);

        $profile = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/financial-profile');
        $this->assertSame('0.00', $profile->json('data.total_receivables'));
        $this->assertSame('16.67', $profile->json('data.total_payables'));
        $this->assertSame($scenario['mohamed']->id, $profile->json('data.payables_to.0.counterparty.id'));
        $this->assertSame('16.67', $profile->json('data.payables_to.0.amount'));
        $this->assertSame('0.00', $this->sumNets(app(BalanceCalculationService::class)->balancesForHousing($scenario['housing'])));

        $outstanding = $debts->outstandingDebtsForHousing($scenario['housing']);
        $this->assertCount(1, $outstanding);
        $this->assertSame('16.67', $outstanding[0]->amount);
    }
}
