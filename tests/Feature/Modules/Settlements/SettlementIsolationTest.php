<?php

namespace Tests\Feature\Modules\Settlements;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementIsolationTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_another_housing_cannot_see_or_change_a_settlement(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '8.00'))->json('data.id');

        [$otherUser, , $outsider] = $this->makeAdminHousing(['name' => 'Other']);
        Sanctum::actingAs($otherUser);

        $this->assertErrorEnvelope($this->getJson('/api/v1/settlements/'.$id), 404, 'NOT_FOUND');
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements/'.$id.'/confirm'), 404, 'NOT_FOUND');
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'Another housing must not cancel this.',
        ]), 404, 'NOT_FOUND');

        $list = $this->getJson('/api/v1/settlements');
        $this->assertSuccessEnvelope($list);
        $this->assertSame(0, $list->json('meta.total'));

        $cross = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $outsider->id, '1.00'));
        $this->assertErrorEnvelope($cross, 422, 'VALIDATION_ERROR');
    }
}
