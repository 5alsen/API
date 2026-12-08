<?php

namespace Tests\Feature\Modules\Reports;

use App\Modules\Purchases\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class ReportsTimeSeriesTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_series_fill_empty_buckets_and_default_to_thirty_days(): void
    {
        $scenario = $this->scenarioA();

        $daily = $this->getJson('/api/v1/reports/daily?from=2026-12-01&to=2026-12-03');
        $this->assertSame('day', $daily->json('data.grouping'));
        $this->assertCount(3, $daily->json('data.series'));
        $this->assertSame('2026-12-01', $daily->json('data.series.0.date'));
        $this->assertSame('300.00', $daily->json('data.series.0.amount'));
        $this->assertSame(1, $daily->json('data.series.0.purchase_count'));
        $this->assertSame('2026-12-02', $daily->json('data.series.1.date'));
        $this->assertSame('0.00', $daily->json('data.series.1.amount'));
        $this->assertSame(0, $daily->json('data.series.1.purchase_count'));
        $this->assertSame('0.00', $daily->json('data.series.2.amount'));

        $weekly = $this->getJson('/api/v1/reports/weekly?from=2026-11-30&to=2026-12-20');
        $this->assertSame('week', $weekly->json('data.grouping'));
        $this->assertSame([
            ['date' => '2026-11-30', 'amount' => '300.00', 'purchase_count' => 1],
            ['date' => '2026-12-07', 'amount' => '0.00', 'purchase_count' => 0],
            ['date' => '2026-12-14', 'amount' => '0.00', 'purchase_count' => 0],
        ], $weekly->json('data.series'));

        $monthly = $this->getJson('/api/v1/reports/monthly?from=2026-10-01&to=2026-12-31');
        $this->assertSame('month', $monthly->json('data.grouping'));
        $this->assertSame('2026-10', $monthly->json('data.series.0.date'));
        $this->assertSame('0.00', $monthly->json('data.series.0.amount'));
        $this->assertSame('2026-11', $monthly->json('data.series.1.date'));
        $this->assertSame('0.00', $monthly->json('data.series.1.amount'));
        $this->assertSame('2026-12', $monthly->json('data.series.2.date'));
        $this->assertSame('300.00', $monthly->json('data.series.2.amount'));

        $today = Carbon::today();
        $inside = $today->copy()->subDays(2)->setTime(10, 0);
        $outside = $today->copy()->subDays(40)->setTime(10, 0);
        Purchase::factory()->create([
            'housing_id' => $scenario['housing']->id,
            'created_by' => $scenario['ahmed']->id,
            'total_amount' => '12.00',
            'status' => 'confirmed',
            'confirmed_by' => $scenario['ahmed']->id,
            'confirmed_at' => now(),
            'purchased_at' => $inside,
        ]);
        Purchase::factory()->create([
            'housing_id' => $scenario['housing']->id,
            'created_by' => $scenario['ahmed']->id,
            'total_amount' => '9.00',
            'status' => 'confirmed',
            'confirmed_by' => $scenario['ahmed']->id,
            'confirmed_at' => now(),
            'purchased_at' => $outside,
        ]);

        $default = $this->getJson('/api/v1/reports/daily');
        $this->assertSame($today->copy()->subDays(29)->toDateString(), $default->json('data.period.from'));
        $this->assertSame($today->toDateString(), $default->json('data.period.to'));
        $this->assertCount(30, $default->json('data.series'));
        $included = collect($default->json('data.series'))->keyBy('date');
        $this->assertSame('12.00', $included[$inside->toDateString()]['amount']);
        $this->assertArrayNotHasKey($outside->toDateString(), $included->all());
    }
}
