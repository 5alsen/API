<?php

namespace Tests\Feature\Modules\Settlements;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

/**
 * SQLite ignores FOR UPDATE, so this does not prove a MySQL row lock.
 * It does prove a second confirm cannot land on a row that is already confirmed,
 * and that confirm and cancel leave a single status.
 */
class SettlementConcurrencyTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_a_second_confirm_does_not_apply_twice(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');

        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();
        $second = $this->postJson('/api/v1/settlements/'.$id.'/confirm');

        $this->assertErrorEnvelope($second, 422, 'BUSINESS_RULE_VIOLATION', 'settlement_not_pending');
        $this->assertSame(1, \App\Modules\Settlements\Models\Settlement::query()->where('status', 'confirmed')->count());
    }

    public function test_confirm_then_cancel_leaves_one_status(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '8.00'))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$id.'/confirm')->assertOk();
        $this->postJson('/api/v1/settlements/'.$id.'/cancel', [
            'cancellation_reason' => 'Cancelled after it had been confirmed.',
        ])->assertOk();

        $row = \App\Modules\Settlements\Models\Settlement::query()->findOrFail($id);
        $this->assertSame('cancelled', $row->status->value);
        $this->assertNotNull($row->confirmed_at);
        $this->assertNotNull($row->cancelled_at);
    }
}
