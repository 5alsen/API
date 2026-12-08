<?php

namespace Tests\Feature\Modules\Settlements;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementAuthorizationTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_the_role_matrix(): void
    {
        $scenario = $this->scenarioA();
        $payload = $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '8.00');

        $adminCreated = $this->postJson('/api/v1/settlements', $payload);
        $this->assertSuccessEnvelope($adminCreated, 201);

        $this->actAsMember($scenario['mahmoud']);
        $memberCreated = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['mohamed']->id, '4.00'));
        $this->assertSuccessEnvelope($memberCreated, 201);
        $pendingId = $memberCreated->json('data.id');

        $this->actAsMember($scenario['ali']);
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements', $payload), 403, 'FORBIDDEN');
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements/'.$adminCreated->json('data.id').'/confirm'), 403, 'FORBIDDEN');

        $this->actAsMember($scenario['ahmed']);
        $this->postJson('/api/v1/settlements/'.$adminCreated->json('data.id').'/confirm')->assertOk();
        $this->postJson('/api/v1/settlements/'.$adminCreated->json('data.id').'/cancel', [
            'cancellation_reason' => 'Admin reverses a confirmed settlement.',
        ])->assertOk();

        $this->actAsMember($scenario['mahmoud']);
        $this->postJson('/api/v1/settlements/'.$pendingId.'/cancel', [
            'cancellation_reason' => 'The payer cancels their own pending row.',
        ])->assertOk();

        $this->actAsMember($scenario['ahmed']);
        $confirmed = $this->postJson('/api/v1/settlements', $payload)->json('data.id');
        $this->postJson('/api/v1/settlements/'.$confirmed.'/confirm')->assertOk();
        $this->actAsMember($scenario['mahmoud']);
        $this->assertErrorEnvelope($this->postJson('/api/v1/settlements/'.$confirmed.'/cancel', [
            'cancellation_reason' => 'A member cannot cancel a confirmed settlement.',
        ]), 403, 'FORBIDDEN');
    }

    public function test_a_guest_cannot_create_a_settlement(): void
    {
        $response = $this->postJson('/api/v1/settlements', [
            'from_member_id' => 1,
            'to_member_id' => 2,
            'amount' => '1.00',
            'paid_at' => '2026-12-01T10:00:00+00:00',
        ]);

        $this->assertErrorEnvelope($response, 401, 'UNAUTHENTICATED');
    }
}
