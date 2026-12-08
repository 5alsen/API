<?php

namespace Tests\Feature\Modules\ActivityLogs;

use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class MemberActivityLogTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_create_update_deactivate_and_reactivate_each_write_one_row(): void
    {
        [$admin, $housing, $actor] = $this->makeAdminHousing();
        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/v1/members', [
            'name' => 'Mohamed',
            'username' => 'mohamed',
            'password' => 'password',
            'display_name' => 'Mohamed',
        ]);
        $this->assertSuccessEnvelope($created, 201);
        $memberId = $created->json('data.id');

        $this->assertSame(1, ActivityLog::query()->where('action', 'member.created')->count());
        $createdRow = ActivityLog::query()->where('action', 'member.created')->first();
        $this->assertSame('HousingMember', $createdRow->entity_type);
        $this->assertSame($memberId, $createdRow->entity_id);
        $this->assertSame($actor->id, $createdRow->member_id);
        $this->assertSame('Mohamed', $createdRow->new_values['display_name']);
        $this->assertArrayNotHasKey('password', $createdRow->new_values);

        $updated = $this->putJson('/api/v1/members/'.$memberId, [
            'display_name' => 'Mohamed Ali',
        ]);
        $this->assertSuccessEnvelope($updated);
        $this->assertSame(1, ActivityLog::query()->where('action', 'member.updated')->count());
        $this->assertSame('Mohamed', ActivityLog::query()->where('action', 'member.updated')->first()->old_values['display_name']);
        $this->assertSame('Mohamed Ali', ActivityLog::query()->where('action', 'member.updated')->first()->new_values['display_name']);

        $deactivated = $this->patchJson('/api/v1/members/'.$memberId.'/status', [
            'status' => MemberStatus::Inactive->value,
        ]);
        $this->assertSuccessEnvelope($deactivated);
        $this->assertSame(1, ActivityLog::query()->where('action', 'member.deactivated')->count());
        $this->assertSame(
            __('messages.activity_member_deactivated', ['name' => 'Mohamed Ali']),
            ActivityLog::query()->where('action', 'member.deactivated')->first()->description,
        );

        $reactivated = $this->patchJson('/api/v1/members/'.$memberId.'/status', [
            'status' => MemberStatus::Active->value,
        ]);
        $this->assertSuccessEnvelope($reactivated);
        $this->assertSame(1, ActivityLog::query()->where('action', 'member.reactivated')->count());
        $this->assertSame('inactive', ActivityLog::query()->where('action', 'member.reactivated')->first()->old_values['status']);
        $this->assertSame('active', ActivityLog::query()->where('action', 'member.reactivated')->first()->new_values['status']);
        $this->assertSame($housing->id, ActivityLog::query()->where('action', 'member.reactivated')->first()->housing_id);
    }
}
