<?php

namespace Tests\Feature\Modules\Reports;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class ReportsOverviewTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_an_empty_housing_reports_zeros_and_no_leaders(): void
    {
        [$user] = $this->makeAdminHousing(['name' => 'Empty']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/reports/overview');

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Overview report retrieved.', $response->json('message'));
        $this->assertSame(0, $response->json('data.purchases.count'));
        $this->assertSame('0.00', $response->json('data.purchases.total_expenses'));
        $this->assertSame('0.00', $response->json('data.purchases.average_per_purchase'));
        $this->assertSame(1, $response->json('data.members.active_count'));
        $this->assertNull($response->json('data.members.top_contributor'));
        $this->assertNull($response->json('data.members.top_consumer'));
        $this->assertSame('0.00', $response->json('data.members.average_consumption_per_member'));
        $this->assertSame(0, $response->json('data.categories.total_categories_used'));
        $this->assertNull($response->json('data.categories.top_category'));
        $this->assertSame('0.00', $response->json('data.finance.total_receivables'));
        $this->assertSame('0.00', $response->json('data.finance.total_payables'));
        $this->assertSame('0.00', $response->json('data.finance.total_confirmed_settlements'));
        $this->assertNull($response->json('data.period.from'));
        $this->assertNull($response->json('data.period.to'));
    }

    public function test_scenario_a_leaders_use_the_largest_amount_then_member_id(): void
    {
        $scenario = $this->scenarioA();

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $response = $this->getJson('/api/v1/reports/overview');

        $this->assertSuccessEnvelope($response);
        $this->assertSame(1, $response->json('data.purchases.count'));
        $this->assertSame('300.00', $response->json('data.purchases.total_expenses'));
        $this->assertSame('300.00', $response->json('data.purchases.average_per_purchase'));
        $this->assertSame(4, $response->json('data.members.active_count'));
        $this->assertSame($scenario['mohamed']->id, $response->json('data.members.top_contributor.id'));
        $this->assertSame('Mohamed', $response->json('data.members.top_contributor.display_name'));
        $this->assertSame('150.00', $response->json('data.members.top_contributor.amount'));
        $this->assertSame($scenario['mohamed']->id, $response->json('data.members.top_consumer.id'));
        $this->assertSame('133.33', $response->json('data.members.top_consumer.amount'));
        $this->assertSame('75.00', $response->json('data.members.average_consumption_per_member'));
        $this->assertSame(1, $response->json('data.categories.total_categories_used'));
        $this->assertSame('Meals', $response->json('data.categories.top_category.name'));
        $this->assertSame('300.00', $response->json('data.categories.top_category.amount'));
        $this->assertSame('100.00', $response->json('data.categories.top_category.percentage'));
        $this->assertSame('33.33', $response->json('data.finance.total_receivables'));
        $this->assertSame('33.33', $response->json('data.finance.total_payables'));
        $this->assertLessThanOrEqual(8, count($queries), implode("\n", $queries));

        $outside = $this->getJson('/api/v1/reports/overview?from=2026-11-01&to=2026-11-30');
        $this->assertSame(0, $outside->json('data.purchases.count'));
        $this->assertSame('0.00', $outside->json('data.purchases.total_expenses'));
        $this->assertSame('33.33', $outside->json('data.finance.total_receivables'));
    }

    public function test_equal_totals_break_the_tie_by_member_id(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$first, $second] = $members;
        $this->confirmPurchase($this->makePurchase($housing, $first, $category, '100.00', [[
            'name' => 'Split',
            'total' => '100.00',
            'shares' => [$first->id => '50.00', $second->id => '50.00'],
        ]], [$first->id => '50.00', $second->id => '50.00']))->assertOk();

        $response = $this->getJson('/api/v1/reports/overview');

        $this->assertSame($first->id, $response->json('data.members.top_contributor.id'));
        $this->assertSame($first->id, $response->json('data.members.top_consumer.id'));
        $this->assertSame('50.00', $response->json('data.members.top_contributor.amount'));
    }

    public function test_a_partial_settlement_shrinks_the_finance_snapshot(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '8.00',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $response = $this->getJson('/api/v1/reports/overview');

        $this->assertSame('25.33', $response->json('data.finance.total_receivables'));
        $this->assertSame('25.33', $response->json('data.finance.total_payables'));
        $this->assertSame('8.00', $response->json('data.finance.total_confirmed_settlements'));
        $this->assertSame('300.00', $response->json('data.purchases.total_expenses'));

        $this->actAsMember($scenario['mahmoud']);
        $this->getJson('/api/v1/reports/overview')->assertOk()->assertJsonPath('data.finance.total_receivables', '25.33');
    }

    public function test_a_full_settlement_leaves_the_other_direction(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '16.66',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $this->getJson('/api/v1/reports/overview')
            ->assertJsonPath('data.finance.total_receivables', '16.67')
            ->assertJsonPath('data.finance.total_payables', '16.67');
    }

    public function test_guests_are_rejected(): void
    {
        $this->assertErrorEnvelope($this->getJson('/api/v1/reports/overview'), 401, 'UNAUTHENTICATED');
    }

    public function test_a_reversed_range_is_rejected(): void
    {
        [$user] = $this->makeAdminHousing(['name' => 'Range']);
        Sanctum::actingAs($user);

        $this->assertErrorEnvelope(
            $this->getJson('/api/v1/reports/overview?from=2026-12-31&to=2026-12-01'),
            422,
            'VALIDATION_ERROR',
        );
        $this->assertInstanceOf(User::class, $user);
    }
}
