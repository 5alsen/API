<?php

namespace Tests\Feature\Modules\Reports;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class ReportsMembersTest extends TestCase
{
    use CreatesScenarioA;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_scenario_a_matches_paid_consumed_and_includes_a_member_with_no_activity(): void
    {
        $scenario = $this->scenarioA();
        [, $quiet] = $this->makeHousingMember($scenario['housing'], userAttributes: ['name' => 'Quiet']);

        $response = $this->getJson('/api/v1/reports/members');

        $this->assertSuccessEnvelope($response);
        $rows = collect($response->json('data.members'))->keyBy('display_name');

        $this->assertSame(['Mohamed', 'Ahmed', 'Ali', 'Mahmoud', 'Quiet'], $rows->keys()->all());
        $this->assertSame('150.00', $rows['Mohamed']['total_paid']);
        $this->assertSame('133.33', $rows['Mohamed']['total_consumed']);
        $this->assertSame('16.67', $rows['Mohamed']['net_balance']);
        $this->assertSame(1, $rows['Mohamed']['purchase_count_as_payer']);
        $this->assertSame(3, $rows['Mohamed']['item_count_as_consumer']);
        $this->assertSame('100.00', $rows['Ahmed']['total_paid']);
        $this->assertSame('83.34', $rows['Ahmed']['total_consumed']);
        $this->assertSame('16.66', $rows['Ahmed']['net_balance']);
        $this->assertSame(2, $rows['Ahmed']['item_count_as_consumer']);
        $this->assertSame('50.00', $rows['Ali']['total_paid']);
        $this->assertSame('50.00', $rows['Ali']['total_consumed']);
        $this->assertSame('0.00', $rows['Ali']['net_balance']);
        $this->assertSame(1, $rows['Ali']['item_count_as_consumer']);
        $this->assertSame('0.00', $rows['Mahmoud']['total_paid']);
        $this->assertSame('33.33', $rows['Mahmoud']['total_consumed']);
        $this->assertSame('-33.33', $rows['Mahmoud']['net_balance']);
        $this->assertSame(0, $rows['Mahmoud']['purchase_count_as_payer']);
        $this->assertSame(1, $rows['Mahmoud']['item_count_as_consumer']);
        $this->assertSame('0.00', $rows['Quiet']['total_paid']);
        $this->assertSame('0.00', $rows['Quiet']['total_consumed']);
        $this->assertSame('0.00', $rows['Quiet']['net_balance']);
        $this->assertSame(0, $rows['Quiet']['purchase_count_as_payer']);
        $this->assertSame(0, $rows['Quiet']['item_count_as_consumer']);
        $this->assertSame('active', $rows['Quiet']['status']);
        $this->assertSame($quiet->id, $rows['Quiet']['id']);
    }
}
