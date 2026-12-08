<?php

namespace Tests\Feature\Modules\Settlements;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementTransactionHistoryTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_settlement_rows_are_typed_sorted_and_filtered_by_paid_at(): void
    {
        $scenario = $this->scenarioA();
        $early = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '8.00',
            '2026-01-15T10:00:00+00:00',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$early.'/confirm')->assertOk();

        $later = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['mohamed']->id,
            '5.00',
            '2026-06-15T10:00:00+00:00',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$later.'/confirm')->assertOk();

        $paid = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/transactions?type=settlement');
        $this->assertSame(2, $paid->json('meta.total'));
        $this->assertSame(['settlement_paid', 'settlement_paid'], array_column($paid->json('data'), 'type'));
        $this->assertStringStartsWith('2026-06-15', $paid->json('data.0.date'));
        $this->assertSame($scenario['mohamed']->id, $paid->json('data.0.counterparty.id'));
        $this->assertSame('5.00', $paid->json('data.0.amount'));

        $received = $this->getJson('/api/v1/members/'.$scenario['ahmed']->id.'/transactions?type=settlement');
        $this->assertSame(1, $received->json('meta.total'));
        $this->assertSame('settlement_received', $received->json('data.0.type'));
        $this->assertSame($scenario['mahmoud']->id, $received->json('data.0.counterparty.id'));
        $this->assertSame('8.00', $received->json('data.0.amount'));

        $ranged = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/transactions?type=settlement&from=2026-06-01&to=2026-06-30');
        $this->assertSame(1, $ranged->json('meta.total'));
        $this->assertSame('5.00', $ranged->json('data.0.amount'));

        $mixed = $this->getJson('/api/v1/members/'.$scenario['mahmoud']->id.'/transactions');
        $dates = array_column($mixed->json('data'), 'date');
        $sorted = $dates;
        rsort($sorted);
        $this->assertSame($sorted, $dates);
        $this->assertContains('settlement_paid', array_column($mixed->json('data'), 'type'));
        $this->assertContains('consumption', array_column($mixed->json('data'), 'type'));
    }
}
