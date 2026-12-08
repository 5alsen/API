<?php

namespace Tests\Feature\Modules\Reports;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class ReportsQueryBudgetTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_every_report_stays_within_eight_queries(): void
    {
        $this->scenarioA();
        $recorded = [];
        $active = 0;
        DB::listen(function ($query) use (&$recorded, &$active): void {
            $recorded[$active][] = $query->sql;
        });

        foreach ([
            '/api/v1/reports/overview',
            '/api/v1/reports/expenses',
            '/api/v1/reports/categories',
            '/api/v1/reports/members',
            '/api/v1/reports/daily?from=2026-12-01&to=2026-12-03',
            '/api/v1/reports/weekly?from=2026-11-30&to=2026-12-20',
            '/api/v1/reports/monthly?from=2026-10-01&to=2026-12-31',
        ] as $index => $uri) {
            $active = $index;
            $recorded[$index] = [];
            $response = $this->getJson($uri);
            $this->assertSuccessEnvelope($response);
            $this->assertLessThanOrEqual(8, count($recorded[$index]), $uri."\n".implode("\n", $recorded[$index]));
        }
    }
}
