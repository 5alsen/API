<?php

namespace Tests\Feature\Modules\ActivityLogs;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class ActivityLogEndpointTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_filters_pagination_and_admin_only_access(): void
    {
        [$admin, $housing, $actor] = $this->makeAdminHousing();
        [$member] = $this->makeHousingMember($housing);
        Sanctum::actingAs($admin);

        $first = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'First']));
        $second = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'Second']));
        $third = $this->postJson('/api/v1/categories', ['name' => 'Meals']);
        $this->assertSuccessEnvelope($first, 201);
        $this->assertSuccessEnvelope($second, 201);
        $this->assertSuccessEnvelope($third, 201);

        $purchaseId = $first->json('data.id');

        $filtered = $this->getJson('/api/v1/activity-logs?entity_type=Purchase&entity_id='.$purchaseId.'&action=purchase.created&user_id='.$actor->user_id);
        $this->assertSuccessEnvelope($filtered);
        $this->assertPaginationMeta($filtered);
        $filtered->assertJsonPath('meta.total', 1);
        $filtered->assertJsonPath('data.0.entity_id', $purchaseId);
        $filtered->assertJsonPath('data.0.action.value', 'purchase.created');
        $filtered->assertJsonPath('data.0.actor.id', $actor->id);

        $page = $this->getJson('/api/v1/activity-logs?per_page=1');
        $this->assertSuccessEnvelope($page);
        $page->assertJsonPath('meta.per_page', 1);
        $page->assertJsonPath('meta.total', 3);
        $page->assertJsonPath('meta.last_page', 3);
        $this->assertCount(1, $page->json('data'));

        $window = $this->getJson('/api/v1/activity-logs?from='.now()->toDateString().'&to='.now()->toDateString());
        $window->assertJsonPath('meta.total', 3);

        $empty = $this->getJson('/api/v1/activity-logs?from='.now()->addDay()->toDateString());
        $empty->assertJsonPath('meta.total', 0);

        Sanctum::actingAs($member);
        $forbidden = $this->getJson('/api/v1/activity-logs');
        $this->assertErrorEnvelope($forbidden, 403, 'FORBIDDEN');

        $logId = $filtered->json('data.0.id');
        $forbiddenShow = $this->getJson('/api/v1/activity-logs/'.$logId);
        $this->assertErrorEnvelope($forbiddenShow, 403, 'FORBIDDEN');
    }
}
