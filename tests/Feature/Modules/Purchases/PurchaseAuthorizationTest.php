<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Purchases\Models\Purchase;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class PurchaseAuthorizationTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_admin_and_member_can_crud_drafts(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        [$memberUser] = $this->makeHousingMember($housing, HousingRole::Member);
        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'Admin draft']));
        $this->assertSuccessEnvelope($created, 201);
        $id = $created->json('data.id');
        $this->putJson('/api/v1/purchases/'.$id, $this->purchasePayload(['title' => 'Admin edit']))
            ->assertJsonPath('data.title', 'Admin edit');
        $this->assertSuccessEnvelope($this->deleteJson('/api/v1/purchases/'.$id));

        Sanctum::actingAs($memberUser);
        $memberDraft = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'Member draft']));
        $this->assertSuccessEnvelope($memberDraft, 201);
        $memberId = $memberDraft->json('data.id');
        $this->putJson('/api/v1/purchases/'.$memberId, $this->purchasePayload(['title' => 'Member edit']))
            ->assertJsonPath('data.title', 'Member edit');
        $this->getJson('/api/v1/purchases/'.$memberId)->assertJsonPath('data.title', 'Member edit');
        $this->assertSuccessEnvelope($this->deleteJson('/api/v1/purchases/'.$memberId));
    }

    public function test_inactive_or_left_member_cannot_create_a_draft(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        [$inactiveUser, $inactive] = $this->makeHousingMember($housing);
        $inactive->update(['status' => MemberStatus::Inactive]);
        [$leftUser, $left] = $this->makeHousingMember($housing);
        $left->update(['status' => MemberStatus::Left, 'left_at' => now()]);

        Sanctum::actingAs($inactiveUser);
        $inactiveResponse = $this->postJson('/api/v1/purchases', $this->purchasePayload());
        $this->assertErrorEnvelope($inactiveResponse, 403, 'FORBIDDEN', 'housing_forbidden');

        Sanctum::actingAs($leftUser);
        $leftResponse = $this->postJson('/api/v1/purchases', $this->purchasePayload());
        $this->assertErrorEnvelope($leftResponse, 403, 'FORBIDDEN', 'housing_forbidden');

        $this->assertSame(0, Purchase::query()->where('housing_id', $housing->id)->count());
        $this->assertNotNull($admin->id);
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/purchases', $this->purchasePayload());

        $this->assertErrorEnvelope($response, 401, 'UNAUTHENTICATED');
    }
}
