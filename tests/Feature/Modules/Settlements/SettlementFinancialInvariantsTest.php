<?php

namespace Tests\Feature\Modules\Settlements;

use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\FinancialSummaryService;
use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementFinancialInvariantsTest extends TestCase
{
    use ConfirmsPurchases;
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_nets_stay_zero_through_settlement_and_cancellation(): void
    {
        $scenario = $this->scenarioA();
        $reports = [];
        $reports['before'] = $this->snapshot($scenario['housing']);

        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '10.00'))->json('data.id');
        $reports['pending'] = $this->snapshot($scenario['housing']);
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();
        $reports['confirmed'] = $this->snapshot($scenario['housing']);
        $this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'Reversed to prove the nets still sum to zero.',
        ])->assertOk();
        $reports['cancelled'] = $this->snapshot($scenario['housing']);

        foreach ($reports as $report) {
            $this->assertSame('0.00', $report['sum_nets']);
            $this->assertSame($report['receivables'], $report['payables']);
            $this->assertSame($report['receivables'], $report['outstanding_plus_settlements']);
        }

        $this->assertSame('33.33', $reports['before']['outstanding']);
        $this->assertSame('0.00', $reports['before']['settlements']);
        $this->assertSame('23.33', $reports['confirmed']['outstanding']);
        $this->assertSame('10.00', $reports['confirmed']['settlements']);
        $this->assertSame('33.33', $reports['cancelled']['outstanding']);
        $this->assertSame('0.00', $reports['cancelled']['settlements']);
    }

    /**
     * @return array<string, string>
     */
    private function snapshot($housing): array
    {
        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing);
        $overview = app(FinancialSummaryService::class)->overview($housing);
        $outstanding = Money::zero();

        foreach (app(DebtCalculationService::class)->outstandingDebtsForHousing($housing) as $debt) {
            $this->assertTrue(Money::compare($debt->amount, '0.00') === 1);
            $outstanding = $outstanding->plus(Money::of($debt->amount));
        }

        $combined = $outstanding->plus(Money::of($overview->totalConfirmedSettlements));

        return [
            'sum_nets' => $this->sumNets($balances),
            'receivables' => $overview->totalReceivables,
            'payables' => $overview->totalPayables,
            'outstanding' => $outstanding->amount(),
            'settlements' => $overview->totalConfirmedSettlements,
            'outstanding_plus_settlements' => $combined->amount(),
        ];
    }
}
