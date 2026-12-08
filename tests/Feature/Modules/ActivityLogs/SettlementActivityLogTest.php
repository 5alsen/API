<?php

namespace Tests\Feature\Modules\ActivityLogs;

use App\Modules\ActivityLogs\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementActivityLogTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_create_confirm_and_cancel_each_write_one_row(): void
    {
        $scenario = $this->scenarioA();
        $before = ActivityLog::query()->count();

        $created = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['ahmed']->id,
            '16.66',
        ));
        $this->assertSuccessEnvelope($created, 201);
        $id = $created->json('data.id');

        $this->assertSame(1, ActivityLog::query()->where('action', 'settlement.created')->count());
        $this->assertSame($before + 1, ActivityLog::query()->count());
        $createdRow = ActivityLog::query()->where('action', 'settlement.created')->first();
        $this->assertSame('Settlement', $createdRow->entity_type);
        $this->assertSame($id, $createdRow->entity_id);
        $this->assertSame('16.66', $createdRow->new_values['amount']);
        $this->assertSame('pending', $createdRow->new_values['status']);

        $confirmed = $this->postJson('/api/v1/settlements/'.$id.'/confirm');
        $this->assertSuccessEnvelope($confirmed);
        $this->assertSame(1, ActivityLog::query()->where('action', 'settlement.confirmed')->count());
        $confirmedRow = ActivityLog::query()->where('action', 'settlement.confirmed')->first();
        $this->assertSame('pending', $confirmedRow->old_values['status']);
        $this->assertSame('confirmed', $confirmedRow->new_values['status']);
        $this->assertSame(__('messages.activity_settlement_confirmed', ['amount' => '16.66']), $confirmedRow->description);

        $second = $this->postJson('/api/v1/settlements', $this->settlementPayload(
            $scenario['mahmoud']->id,
            $scenario['mohamed']->id,
            '10.00',
        ));
        $this->assertSuccessEnvelope($second, 201);

        $cancelled = $this->postJson('/api/v1/settlements/'.$second->json('data.id').'/cancel', [
            'cancellation_reason' => 'Entered the wrong amount',
        ]);
        $this->assertSuccessEnvelope($cancelled);
        $this->assertSame(1, ActivityLog::query()->where('action', 'settlement.cancelled')->count());
        $cancelledRow = ActivityLog::query()->where('action', 'settlement.cancelled')->first();
        $this->assertSame('Entered the wrong amount', $cancelledRow->new_values['cancellation_reason']);
        $this->assertSame('cancelled', $cancelledRow->new_values['status']);
    }
}
