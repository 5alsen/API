<?php

namespace Tests\Feature\Modules\Reports;

use App\Modules\Categories\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class ReportsExpensesTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_confirmed_spending_is_grouped_and_drafts_and_cancellations_stay_out_of_the_total(): void
    {
        $scenario = $this->scenarioA();
        $category = Category::query()->findOrFail($scenario['purchase']->items()->value('category_id'));
        $draft = $this->makePurchase($scenario['housing'], $scenario['ahmed'], $category, '40.00', [[
            'name' => 'Draft',
            'total' => '40.00',
            'shares' => [$scenario['ali']->id => '40.00'],
        ]], [$scenario['ahmed']->id => '40.00']);
        $draft->forceFill(['purchased_at' => '2026-11-15 10:00:00'])->save();

        $cancelled = $this->makePurchase($scenario['housing'], $scenario['ahmed'], $category, '20.00', [[
            'name' => 'Cancelled',
            'total' => '20.00',
            'shares' => [$scenario['ali']->id => '20.00'],
        ]], [$scenario['ahmed']->id => '20.00']);
        $this->confirmPurchase($cancelled)->assertOk();
        $this->postJson('/api/v1/purchases/'.$cancelled->id.'/cancel', [
            'cancellation_reason' => 'Removed from the expense total.',
        ])->assertOk();

        $confirmed = $this->getJson('/api/v1/reports/expenses');
        $this->assertSuccessEnvelope($confirmed);
        $this->assertSame('300.00', $confirmed->json('data.total'));
        $this->assertSame(1, $confirmed->json('data.by_status.confirmed_count'));
        $this->assertSame(1, $confirmed->json('data.by_status.draft_count'));
        $this->assertSame(1, $confirmed->json('data.by_status.cancelled_count'));
        $months = collect($confirmed->json('data.by_month'))->keyBy('month');
        $this->assertArrayNotHasKey('2026-11', $months->all());
        $this->assertSame('300.00', $months['2026-12']['amount']);

        $daily = $this->getJson('/api/v1/reports/expenses?group=day&from=2026-12-01&to=2026-12-01');
        $this->assertSame('300.00', $daily->json('data.total'));
        $this->assertSame('2026-12-01', $daily->json('data.by_day.0.day'));

        $weekly = $this->getJson('/api/v1/reports/expenses?group=week&from=2026-12-01&to=2026-12-01');
        $this->assertSame('2026-11-30', $weekly->json('data.by_week.0.week'));
        $this->assertSame('300.00', $weekly->json('data.by_week.0.amount'));

        $drafts = $this->getJson('/api/v1/reports/expenses?status=draft');
        $this->assertSame('40.00', $drafts->json('data.total'));
        $this->assertSame('2026-11', $drafts->json('data.by_month.0.month'));

        $all = $this->getJson('/api/v1/reports/expenses?status=all');
        $this->assertSame('340.00', $all->json('data.total'));

        $empty = $this->getJson('/api/v1/reports/expenses?from=2020-01-01&to=2020-01-02');
        $this->assertSame('0.00', $empty->json('data.total'));
        $this->assertSame([], $empty->json('data.by_month'));
        $this->assertSame(0, $empty->json('data.by_status.confirmed_count'));
    }
}
