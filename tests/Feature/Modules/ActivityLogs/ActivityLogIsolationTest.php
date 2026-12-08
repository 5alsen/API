<?php

namespace Tests\Feature\Modules\ActivityLogs;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class ActivityLogIsolationTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_a_log_from_another_housing_is_not_found(): void
    {
        [$admin] = $this->makeAdminHousing();
        [$otherAdmin] = $this->makeAdminHousing();
        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/v1/purchases', $this->purchasePayload());
        $this->assertSuccessEnvelope($created, 201);

        $listed = $this->getJson('/api/v1/activity-logs');
        $this->assertSuccessEnvelope($listed);
        $logId = $listed->json('data.0.id');

        Sanctum::actingAs($otherAdmin);
        $show = $this->getJson('/api/v1/activity-logs/'.$logId);
        $this->assertErrorEnvelope($show, 404, 'NOT_FOUND');

        $otherList = $this->getJson('/api/v1/activity-logs');
        $this->assertSuccessEnvelope($otherList);
        $otherList->assertJsonPath('meta.total', 0);
    }
}
