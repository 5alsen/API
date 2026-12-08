<?php

namespace Tests\Feature\Modules\Settlements;

use App\Modules\Settlements\Services\SettlementIntegrity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Feature\Modules\Settlements\Concerns\CreatesSettlements;
use Tests\TestCase;

class SettlementTransactionSafetyTest extends TestCase
{
    use CreatesSettlements;
    use RefreshDatabase;

    public function test_a_failure_during_confirm_rolls_back_to_pending(): void
    {
        $scenario = $this->scenarioA();
        $id = $this->postJson('/api/v1/settlements', $this->settlementPayload($scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'))->json('data.id');

        $this->mock(SettlementIntegrity::class, function ($mock): void {
            $mock->shouldReceive('assert')->once()->andThrow(new RuntimeException('Confirm failed.'));
        });

        $response = $this->postJson('/api/v1/settlements/'.$id.'/confirm');

        $this->assertErrorEnvelope($response, 500, 'SERVER_ERROR');
        $this->assertDatabaseHas('settlements', [
            'id' => $id,
            'status' => 'pending',
            'confirmed_by' => null,
            'confirmed_at' => null,
        ]);
    }
}
