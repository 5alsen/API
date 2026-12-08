<?php

namespace Tests\Feature\Modules\Settlements;

use App\Modules\Finance\Services\DebtCalculationService;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementCreationTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_an_admin_creates_a_pending_settlement_without_changing_debt(): void
    {
        $scenario = $this->scenarioA();
        $response = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'));

        $this->assertSuccessEnvelope($response, 201);
        $this->assertHasMessage($response);
        $this->assertSame('pending', $response->json('data.status.value'));
        $this->assertIsString($response->json('data.status.label'));
        $this->assertNotSame('', $response->json('data.status.label'));
        $this->assertSame('16.66', $response->json('data.amount'));
        $this->assertIsString($response->json('data.amount'));
        $this->assertSame($scenario['ahmed']->id, $response->json('data.created_by.id'));
        $this->assertNull($response->json('data.confirmed_by'));
        $this->assertSame('16.66', app(DebtCalculationService::class)->outstandingBetween($scenario['mahmoud'], $scenario['ahmed']));
        $this->assertSame('16.67', app(DebtCalculationService::class)->outstandingBetween($scenario['mahmoud'], $scenario['mohamed']));
    }

    public function test_the_payer_can_create_and_another_member_cannot(): void
    {
        $scenario = $this->scenarioA();
        $this->actAsMember($scenario['mahmoud']);
        $own = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '8.00'));
        $this->assertSuccessEnvelope($own, 201);
        $this->assertSame($scenario['mahmoud']->id, $own->json('data.created_by.id'));

        $this->actAsMember($scenario['ali']);
        $other = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '1.00'));
        $this->assertErrorEnvelope($other, 403, 'FORBIDDEN');
    }

    public function test_create_rejects_invalid_amounts_members_and_dates(): void
    {
        $scenario = $this->scenarioA();
        $from = $scenario['mahmoud']->id;
        $to = $scenario['ahmed']->id;

        $same = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $from, '1.00'));
        $this->assertErrorEnvelope($same, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_same_member');

        $zero = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $to, '0'));
        $this->assertErrorEnvelope($zero, 422, 'VALIDATION_ERROR');

        $negative = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $to, '-1'));
        $this->assertErrorEnvelope($negative, 422, 'VALIDATION_ERROR');

        $over = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $to, '16.67'));
        $this->assertErrorEnvelope($over, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_exceeds_debt');
        $full = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $to, '16.66'));
        $this->assertSuccessEnvelope($full, 201);

        $partial = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $scenario['mohamed']->id, '10.00'));
        $this->assertSuccessEnvelope($partial, 201);

        $future = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $to, '1.00', now()->addDay()->toIso8601String()));
        $this->assertErrorEnvelope($future, 422, 'VALIDATION_ERROR');

        $scenario['mahmoud']->forceFill(['status' => MemberStatus::Inactive])->save();
        $inactive = $this->postJson('/api/v1/settlements', $this->settlementPayload($from, $to, '1.00'));
        $this->assertErrorEnvelope($inactive, 422, 'BUSINESS_RULE_VIOLATION', 'inactive_member_in_settlement');
    }

    public function test_no_debt_and_a_foreign_member_are_rejected(): void
    {
        [, , $members] = $this->household(2);
        $none = $this->postJson('/api/v1/settlements', $this->settlementPayload($members[0]->id, $members[1]->id, '1.00'));
        $this->assertErrorEnvelope($none, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_exceeds_debt');

        $scenario = $this->scenarioA();
        [, , $outsider] = $this->makeAdminHousing(['name' => 'Outsider']);
        $cross = $this->postJson('/api/v1/settlements', $this->settlementPayload($outsider->id, $scenario['ahmed']->id, '1.00'));
        $this->assertErrorEnvelope($cross, 422, 'VALIDATION_ERROR');
    }
}
