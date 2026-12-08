<?php

namespace Tests\Feature\Modules\Settlements;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementOverviewTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_overview_tracks_confirmed_settlements_by_paid_at(): void
    {
        $scenario = $this->scenarioA();
        $before = $this->getJson('/api/v1/finance/overview');
        $this->assertSame('0.00', $before->json('data.total_confirmed_settlements'));
        $this->assertSame('33.33', $before->json('data.total_receivables'));

        $january = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '8.00',
            '2026-01-10T10:00:00+00:00',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$january.'/confirm')->assertOk();

        $june = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['mohamed']->id,
            '5.00',
            '2026-06-10T10:00:00+00:00',
        ))->json('data.id');
        $this->postJson('/api/v1/settlements/'.$june.'/confirm')->assertOk();

        $all = $this->getJson('/api/v1/finance/overview');
        $this->assertSame('13.00', $all->json('data.total_confirmed_settlements'));
        $this->assertSame('33.33', $all->json('data.total_receivables'));
        $this->assertSame($all->json('data.total_receivables'), $all->json('data.total_payables'));

        $ranged = $this->getJson('/api/v1/finance/overview?from=2026-06-01&to=2026-06-30');
        $this->assertSame('5.00', $ranged->json('data.total_confirmed_settlements'));

        $this->postJson('/api/v1/settlements/'.$june.'/cancel', [
            'cancellation_reason' => 'June payment was reversed.',
        ])->assertOk();
        $after = $this->getJson('/api/v1/finance/overview');
        $this->assertSame('8.00', $after->json('data.total_confirmed_settlements'));
    }
}
