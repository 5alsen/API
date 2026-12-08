<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Finance\Services\BalanceCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class FinanceBalancesEndpointTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_scenario_a_balances_match_the_service_and_are_ordered_by_member_id(): void
    {
        $scenario = $this->scenarioA();
        $expected = app(BalanceCalculationService::class)->balancesForHousing($scenario['housing']);

        $response = $this->getJson('/api/v1/finance/balances');

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Balances retrieved.', $response->json('message'));
        $this->assertNull($response->json('meta'));
        $this->assertCount(4, $response->json('data'));

        $ids = array_column($response->json('data'), 'member_id');
        $sorted = $ids;
        sort($sorted);
        $this->assertSame($sorted, $ids);

        $byName = collect($response->json('data'))->keyBy('display_name');
        $this->assertSame('100.00', $byName['Ahmed']['total_paid']);
        $this->assertSame('83.34', $byName['Ahmed']['total_consumed']);
        $this->assertSame('16.66', $byName['Ahmed']['net_balance']);
        $this->assertSame('150.00', $byName['Mohamed']['total_paid']);
        $this->assertSame('133.33', $byName['Mohamed']['total_consumed']);
        $this->assertSame('16.67', $byName['Mohamed']['net_balance']);
        $this->assertSame('50.00', $byName['Ali']['total_paid']);
        $this->assertSame('50.00', $byName['Ali']['total_consumed']);
        $this->assertSame('0.00', $byName['Ali']['net_balance']);
        $this->assertSame('0.00', $byName['Mahmoud']['total_paid']);
        $this->assertSame('33.33', $byName['Mahmoud']['total_consumed']);
        $this->assertSame('-33.33', $byName['Mahmoud']['net_balance']);

        foreach ($expected as $index => $balance) {
            $this->assertSame($balance->memberId, $response->json('data.'.$index.'.member_id'));
            $this->assertSame($balance->totalPaid, $response->json('data.'.$index.'.total_paid'));
            $this->assertSame($balance->netBalance, $response->json('data.'.$index.'.net_balance'));
        }
    }

    public function test_a_member_with_no_activity_is_returned_as_zero(): void
    {
        [, $housing, $members, $category] = $this->household(3);
        [$payer, $consumer, $idle] = $members;
        $this->confirmPurchase($this->makePurchase($housing, $payer, $category, '10.00', [[
            'name' => 'Tea',
            'total' => '10.00',
            'shares' => [$consumer->id => '10.00'],
        ]], [$payer->id => '10.00']))->assertOk();

        $response = $this->getJson('/api/v1/finance/balances');
        $idleRow = collect($response->json('data'))->firstWhere('member_id', $idle->id);

        $this->assertSame('0.00', $idleRow['total_paid']);
        $this->assertSame('0.00', $idleRow['total_consumed']);
        $this->assertSame('0.00', $idleRow['net_balance']);
    }

    public function test_member_balances_add_receivables_and_payables(): void
    {
        $scenario = $this->scenarioA();

        $response = $this->getJson('/api/v1/finance/member-balances');
        $byName = collect($response->json('data'))->keyBy('display_name');

        $this->assertSuccessEnvelope($response);
        $this->assertSame('16.66', $byName['Ahmed']['total_receivables']);
        $this->assertSame('0.00', $byName['Ahmed']['total_payables']);
        $this->assertSame('16.67', $byName['Mohamed']['total_receivables']);
        $this->assertSame('0.00', $byName['Ali']['total_receivables']);
        $this->assertSame('0.00', $byName['Ali']['total_payables']);
        $this->assertSame('0.00', $byName['Mahmoud']['total_receivables']);
        $this->assertSame('33.33', $byName['Mahmoud']['total_payables']);
        $this->assertSame('-33.33', $byName['Mahmoud']['net_balance']);
        $this->assertNotSame($scenario['ahmed']->id, $scenario['mahmoud']->id);
    }

    public function test_balances_do_not_include_another_housing(): void
    {
        $this->scenarioA();
        [$otherUser, $otherHousing] = $this->makeAdminHousing(['name' => 'Other']);
        Sanctum::actingAs($otherUser);

        $response = $this->getJson('/api/v1/finance/balances');

        $this->assertCount(1, $response->json('data'));
        $this->assertSame($otherHousing->members()->value('id'), $response->json('data.0.member_id'));
        $this->assertSame('0.00', $response->json('data.0.total_paid'));
    }
}
