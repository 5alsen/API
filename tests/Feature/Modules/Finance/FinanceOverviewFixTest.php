<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\MemberFinancialProfileService;
use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class FinanceOverviewFixTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_overview_receivables_match_the_debts_list_after_a_settlement(): void
    {
        $scenario = $this->scenarioA();

        $before = $this->getJson('/api/v1/finance/overview');
        $this->assertSame('33.33', $before->json('data.total_receivables'));
        $this->assertSame($before->json('data.total_receivables'), $before->json('data.total_payables'));
        $this->assertSame('33.33', $this->debtSum($scenario['housing']));

        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '8.00',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $after = $this->getJson('/api/v1/finance/overview');
        $overviewQueries = $queries;

        $debts = $this->getJson('/api/v1/finance/debts?per_page=100');

        $this->assertSuccessEnvelope($after);
        $this->assertSame('25.33', $after->json('data.total_receivables'));
        $this->assertSame('25.33', $after->json('data.total_payables'));
        $this->assertSame('25.33', $this->sumDebtResponse($debts->json('data')));
        $this->assertSame('8.66', app(MemberFinancialProfileService::class)->profile($scenario['ahmed']->fresh())->totalReceivables);
        $this->assertLessThanOrEqual(8, count($overviewQueries), implode("\n", $overviewQueries));

        $this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'The partial payment was reversed.',
        ])->assertOk();

        $restored = $this->getJson('/api/v1/finance/overview');
        $this->assertSame('33.33', $restored->json('data.total_receivables'));
        $this->assertSame($restored->json('data.total_receivables'), $restored->json('data.total_payables'));
        $this->assertSame('33.33', $this->debtSum($scenario['housing']));
    }

    private function debtSum($housing): string
    {
        $sum = Money::zero();

        foreach (app(DebtCalculationService::class)->outstandingDebtsForHousing($housing) as $debt) {
            $sum = $sum->plus(Money::of($debt->amount));
        }

        return $sum->amount();
    }

    /**
     * @param  list<array{amount: string}>  $rows
     */
    private function sumDebtResponse(array $rows): string
    {
        $sum = Money::zero();

        foreach ($rows as $row) {
            $sum = $sum->plus(Money::of($row['amount']));
        }

        return $sum->amount();
    }
}
