<?php

namespace Tests\Feature\Modules\Settlements;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementMemberProfileReflectionTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_profiles_drop_the_settled_direction_and_record_the_payment(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();

        $mahmoud = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/financial-profile');
        $ahmed = $this->getJson('/api/v1/members/'.$scenario['ahmed']->id.'/financial-profile');

        $this->assertSame('0.00', $mahmoud->json('data.total_receivables'));
        $this->assertSame('16.67', $mahmoud->json('data.total_payables'));
        $this->assertSame('16.66', $mahmoud->json('data.total_settlements_paid'));
        $this->assertSame('0.00', $mahmoud->json('data.total_settlements_received'));
        $this->assertCount(1, $mahmoud->json('data.payables_to'));
        $this->assertSame($scenario['mohamed']->id, $mahmoud->json('data.payables_to.0.counterparty.id'));
        $this->assertSame('16.67', $mahmoud->json('data.payables_to.0.amount'));
        $this->assertSame('-33.33', $mahmoud->json('data.net_balance'));

        $this->assertSame('0.00', $ahmed->json('data.total_receivables'));
        $this->assertSame([], $ahmed->json('data.receivables_from'));
        $this->assertSame('16.66', $ahmed->json('data.total_settlements_received'));
        $this->assertSame('0.00', $ahmed->json('data.total_settlements_paid'));
        $this->assertSame('16.66', $ahmed->json('data.net_balance'));
    }
}
