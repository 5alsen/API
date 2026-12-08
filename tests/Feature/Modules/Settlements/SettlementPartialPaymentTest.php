<?php

namespace Tests\Feature\Modules\Settlements;

use App\Modules\Finance\Services\DebtCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementPartialPaymentTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_two_partial_payments_close_the_debt(): void
    {
        $scenario = $this->scenarioA();
        $debts = app(DebtCalculationService::class);
        $from = $scenario['mahmoud'];
        $to = $scenario['ahmed'];

        $first = $this->postJson('/api/v1/settlements', $this->settlementPayload($from->id, $to->id, '8.00'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$first.'/confirm')->assertOk();
        $this->assertSame('8.66', $debts->outstandingBetween($from, $to));

        $second = $this->postJson('/api/v1/settlements', $this->settlementPayload($from->id, $to->id, '8.66'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$second.'/confirm')->assertOk();
        $this->assertSame('0.00', $debts->outstandingBetween($from, $to));

        $extra = $this->postJson('/api/v1/settlements', $this->settlementPayload($from->id, $to->id, '0.01'));
        $this->assertErrorEnvelope($extra, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_exceeds_debt');
    }

    public function test_cancelling_a_partial_payment_reopens_the_full_amount(): void
    {
        $scenario = $this->scenarioA();
        $debts = app(DebtCalculationService::class);
        $from = $scenario['mahmoud'];
        $to = $scenario['ahmed'];

        $partial = $this->postJson('/api/v1/settlements', $this->settlementPayload($from->id, $to->id, '10.00'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$partial.'/confirm')->assertOk();
        $this->assertSame('6.66', $debts->outstandingBetween($from, $to));

        $this->postJson('/api/v1/settlements/'.$partial.'/cancel', [
            'cancellation_reason' => 'The partial payment was reversed.',
        ])->assertOk();
        $this->assertSame('16.66', $debts->outstandingBetween($from, $to));

        $full = $this->postJson('/api/v1/settlements', $this->settlementPayload($from->id, $to->id, '16.66'));
        $this->assertSuccessEnvelope($full, 201);
        $this->postJson('/api/v1/settlements/'.$full->json('data.id').'/confirm')->assertOk();
        $this->assertSame('0.00', $debts->outstandingBetween($from, $to));
    }
}
