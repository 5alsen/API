<?php

namespace Tests\Feature\Modules\Reports;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class CrossEndpointConsistencyTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_reports_match_finance_for_the_same_all_time_figures(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '16.66',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $report = $this->getJson('/api/v1/reports/overview');
        $finance = $this->getJson('/api/v1/finance/overview');
        $expenses = $this->getJson('/api/v1/reports/expenses');
        $reportMembers = collect($this->getJson('/api/v1/reports/members')->json('data.members'))->keyBy('id');
        $balances = collect($this->getJson('/api/v1/finance/balances')->json('data'))->keyBy('member_id');

        $this->assertSame('16.67', $report->json('data.finance.total_receivables'));
        $this->assertSame($finance->json('data.total_receivables'), $report->json('data.finance.total_receivables'));
        $this->assertSame($finance->json('data.total_payables'), $report->json('data.finance.total_payables'));
        $this->assertSame($finance->json('data.total_expenses'), $expenses->json('data.total'));
        $this->assertSame('300.00', $expenses->json('data.total'));

        foreach ($balances as $memberId => $balance) {
            $this->assertSame($balance['total_paid'], $reportMembers[$memberId]['total_paid']);
            $this->assertSame($balance['total_consumed'], $reportMembers[$memberId]['total_consumed']);
            $this->assertSame($balance['net_balance'], $reportMembers[$memberId]['net_balance']);
        }
    }
}
