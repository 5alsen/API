<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Finance\Services\FinancialSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class FinanceOverviewEndpointTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_overview_matches_the_service_for_scenario_a(): void
    {
        $scenario = $this->scenarioA();
        $expected = app(FinancialSummaryService::class)->overview($scenario['housing']);

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $response = $this->getJson('/api/v1/finance/overview');

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Overview retrieved.', $response->json('message'));
        $this->assertNull($response->json('meta'));
        $this->assertSame($expected->confirmedPurchaseCount, $response->json('data.confirmed_purchase_count'));
        $this->assertSame('1', (string) $response->json('data.confirmed_purchase_count'));
        $this->assertSame('300.00', $response->json('data.total_expenses'));
        $this->assertSame('300.00', $response->json('data.total_contributions'));
        $this->assertSame('300.00', $response->json('data.total_consumption'));
        $this->assertSame('33.33', $response->json('data.total_receivables'));
        $this->assertSame('33.33', $response->json('data.total_payables'));
        $this->assertSame(4, $response->json('data.active_member_count'));
        $this->assertLessThanOrEqual(8, count($queries), implode("\n", $queries));
    }

    public function test_date_filters_limit_the_overview(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;
        $january = $this->makePurchase($housing, $payer, $category, '10.00', [[
            'name' => 'January',
            'total' => '10.00',
            'shares' => [$consumer->id => '10.00'],
        ]], [$payer->id => '10.00']);
        $january->forceFill(['purchased_at' => '2026-01-10 09:00:00'])->save();
        $this->confirmPurchase($january)->assertOk();

        $june = $this->makePurchase($housing, $payer, $category, '22.00', [[
            'name' => 'June',
            'total' => '22.00',
            'shares' => [$consumer->id => '22.00'],
        ]], [$payer->id => '22.00']);
        $june->forceFill(['purchased_at' => '2026-06-02 09:00:00'])->save();
        $this->confirmPurchase($june)->assertOk();

        $response = $this->getJson('/api/v1/finance/overview?from=2026-06-01&to=2026-06-30');

        $this->assertSuccessEnvelope($response);
        $this->assertSame(1, $response->json('data.confirmed_purchase_count'));
        $this->assertSame('22.00', $response->json('data.total_expenses'));
    }

    public function test_a_reversed_date_range_is_rejected(): void
    {
        $this->household(1);

        $response = $this->getJson('/api/v1/finance/overview?from=2026-06-30&to=2026-06-01');

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
    }

    public function test_another_housing_is_not_included(): void
    {
        $scenario = $this->scenarioA();
        [$otherUser, $otherHousing] = $this->makeAdminHousing(['name' => 'Other']);
        Sanctum::actingAs($otherUser);

        $response = $this->getJson('/api/v1/finance/overview');

        $this->assertSuccessEnvelope($response);
        $this->assertSame(0, $response->json('data.confirmed_purchase_count'));
        $this->assertSame('0.00', $response->json('data.total_expenses'));
        $this->assertNotSame($scenario['housing']->id, $otherHousing->id);
    }

    public function test_guests_and_inactive_users_are_rejected(): void
    {
        $guest = $this->getJson('/api/v1/finance/overview');
        $this->assertErrorEnvelope($guest, 401, 'UNAUTHENTICATED');

        $scenario = $this->scenarioA();
        $scenario['admin']->forceFill(['is_active' => false])->save();
        Sanctum::actingAs($scenario['admin']->fresh());

        $inactive = $this->getJson('/api/v1/finance/overview');
        $this->assertErrorEnvelope($inactive, 403, 'FORBIDDEN', 'inactive_account');
    }
}
