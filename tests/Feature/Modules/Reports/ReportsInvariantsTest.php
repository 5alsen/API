<?php

namespace Tests\Feature\Modules\Reports;

use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class ReportsInvariantsTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_confirmed_totals_agree_across_the_report_endpoints(): void
    {
        $this->scenarioA();
        $from = '2026-12-01';
        $to = '2026-12-03';

        $expenses = $this->getJson('/api/v1/reports/expenses?from='.$from.'&to='.$to);
        $categories = $this->getJson('/api/v1/reports/categories?from='.$from.'&to='.$to);
        $members = $this->getJson('/api/v1/reports/members?from='.$from.'&to='.$to);
        $daily = $this->getJson('/api/v1/reports/daily?from='.$from.'&to='.$to);

        $categorySum = Money::zero();
        $percentageSum = Money::zero();

        foreach ($categories->json('data.categories') as $row) {
            $categorySum = $categorySum->plus(Money::of($row['amount']));
            $percentageSum = $percentageSum->plus(Money::of($row['percentage']));
        }

        $paid = Money::zero();
        $consumed = Money::zero();

        foreach ($members->json('data.members') as $row) {
            $paid = $paid->plus(Money::of($row['total_paid']));
            $consumed = $consumed->plus(Money::of($row['total_consumed']));
        }

        $series = Money::zero();

        foreach ($daily->json('data.series') as $point) {
            $series = $series->plus(Money::of($point['amount']));
        }

        $this->assertSame($expenses->json('data.total'), $categorySum->amount());
        $this->assertSame($expenses->json('data.total'), $paid->amount());
        $this->assertSame($expenses->json('data.total'), $consumed->amount());
        $this->assertSame($expenses->json('data.total'), $series->amount());
        $this->assertSame('100.00', $percentageSum->amount());
        $this->assertSame('300.00', $expenses->json('data.total'));
    }
}
