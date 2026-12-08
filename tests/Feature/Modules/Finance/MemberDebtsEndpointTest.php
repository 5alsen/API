<?php

namespace Tests\Feature\Modules\Finance;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class MemberDebtsEndpointTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_scenario_a_debts_and_a_member_with_none(): void
    {
        $scenario = $this->scenarioA();

        $mahmoud = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/debts');
        $this->assertSuccessEnvelope($mahmoud);
        $this->assertSame('Debts retrieved.', $mahmoud->json('message'));
        $this->assertNull($mahmoud->json('meta'));
        $this->assertSame([], $mahmoud->json('data.receivables_from'));
        $this->assertCount(2, $mahmoud->json('data.payables_to'));
        $this->assertSame('Ahmed', $mahmoud->json('data.payables_to.0.counterparty.display_name'));
        $this->assertSame('16.66', $mahmoud->json('data.payables_to.0.amount'));
        $this->assertSame('payable', $mahmoud->json('data.payables_to.0.direction'));
        $this->assertSame('Mohamed', $mahmoud->json('data.payables_to.1.counterparty.display_name'));
        $this->assertSame('16.67', $mahmoud->json('data.payables_to.1.amount'));

        $ahmed = $this->getJson('/api/v1/members/'.$scenario['ahmed']->id.'/debts');
        $this->assertCount(1, $ahmed->json('data.receivables_from'));
        $this->assertSame('Mahmoud', $ahmed->json('data.receivables_from.0.counterparty.display_name'));
        $this->assertSame('16.66', $ahmed->json('data.receivables_from.0.amount'));
        $this->assertSame('receivable', $ahmed->json('data.receivables_from.0.direction'));
        $this->assertSame([], $ahmed->json('data.payables_to'));

        $ali = $this->getJson('/api/v1/members/'.$scenario['ali']->id.'/debts');
        $this->assertSame([], $ali->json('data.receivables_from'));
        $this->assertSame([], $ali->json('data.payables_to'));
    }

    public function test_a_member_from_another_housing_is_not_found(): void
    {
        $this->scenarioA();
        [, , $other] = $this->makeAdminHousing(['name' => 'Other']);

        $response = $this->getJson('/api/v1/members/'.$other->id.'/debts');

        $this->assertErrorEnvelope($response, 404, 'NOT_FOUND');
    }
}
