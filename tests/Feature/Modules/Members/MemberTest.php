<?php

namespace Tests\Feature\Modules\Members;

use App\Models\User;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_admin_can_create_a_member(): void
    {
        [$admin] = $this->makeAdminHousing();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/members', [
            'name' => 'Mohamed',
            'username' => 'mohamed',
            'password' => 'password',
            'display_name' => 'Mohamed',
        ]);

        $this->assertSuccessEnvelope($response, 201);
        $response->assertJsonPath('data.display_name', 'Mohamed');
        $response->assertJsonPath('data.role', 'member');
        $response->assertJsonPath('data.user.username', 'mohamed');
        $this->assertArrayNotHasKey('password', $response->json('data'));
        $this->assertArrayNotHasKey('password', $response->json('data.user'));
        $this->assertArrayNotHasKey('remember_token', $response->json('data.user'));

        $created = User::query()->where('username', 'mohamed')->firstOrFail();
        $this->assertTrue(Hash::check('password', $created->password));
    }

    public function test_non_admin_cannot_create_a_member(): void
    {
        [, $housing] = $this->makeAdminHousing();
        [$member] = $this->makeHousingMember($housing);
        Sanctum::actingAs($member);

        $response = $this->postJson('/api/v1/members', [
            'name' => 'Ali',
            'username' => 'ali',
            'password' => 'password',
        ]);

        $this->assertErrorEnvelope($response, 403, 'FORBIDDEN');
    }

    public function test_create_rejects_a_duplicate_username(): void
    {
        [$admin] = $this->makeAdminHousing(['username' => 'ahmed']);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/members', [
            'name' => 'Ahmed Two',
            'username' => 'ahmed',
            'password' => 'password',
        ]);

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
        $response->assertJsonValidationErrors('username');
    }

    public function test_admin_can_update_a_member_and_a_non_admin_cannot(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        [, $membership] = $this->makeHousingMember($housing);
        Sanctum::actingAs($admin);

        $updated = $this->putJson('/api/v1/members/'.$membership->id, [
            'display_name' => 'Updated name',
        ]);

        $this->assertSuccessEnvelope($updated);
        $updated->assertJsonPath('data.display_name', 'Updated name');

        [$other] = $this->makeHousingMember($housing);
        Sanctum::actingAs($other);

        $forbidden = $this->putJson('/api/v1/members/'.$membership->id, [
            'display_name' => 'Blocked',
        ]);

        $this->assertErrorEnvelope($forbidden, 403, 'FORBIDDEN');
        $this->assertSame('Updated name', $membership->fresh()->display_name);
    }

    public function test_admin_can_deactivate_a_member(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        [, $membership] = $this->makeHousingMember($housing);
        Sanctum::actingAs($admin);

        $response = $this->patchJson('/api/v1/members/'.$membership->id.'/status', [
            'status' => MemberStatus::Inactive->value,
        ]);

        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('data.status', 'inactive');
        $this->assertSame(MemberStatus::Inactive, $membership->fresh()->status);
    }

    public function test_last_admin_cannot_be_deactivated(): void
    {
        [$admin, , $membership] = $this->makeAdminHousing();
        Sanctum::actingAs($admin);

        $response = $this->patchJson('/api/v1/members/'.$membership->id.'/status', [
            'status' => MemberStatus::Inactive->value,
        ]);

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'last_admin');
        $this->assertSame('The housing must keep at least one active administrator.', $response->json('message'));
        $this->assertSame(MemberStatus::Active, $membership->fresh()->status);
        $this->assertSame(HousingRole::Admin, $membership->fresh()->role);
    }

    public function test_admin_cannot_update_a_member_from_another_housing(): void
    {
        [$admin] = $this->makeAdminHousing();
        [, , $foreignMember] = $this->makeAdminHousing();
        Sanctum::actingAs($admin);

        $response = $this->putJson('/api/v1/members/'.$foreignMember->id, [
            'display_name' => 'Cross housing',
        ]);

        $this->assertErrorEnvelope($response, 404, 'NOT_FOUND');
        $this->assertNotSame('Cross housing', $foreignMember->fresh()->display_name);
    }

    public function test_member_list_is_paginated(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        $this->makeHousingMember($housing);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/members');

        $this->assertSuccessEnvelope($response);
        $this->assertPaginationMeta($response);
        $response->assertJsonPath('meta.per_page', 20);
        $response->assertJsonPath('meta.current_page', 1);
        $response->assertJsonPath('meta.total', 2);
        $this->assertCount(2, $response->json('data'));

        $this->getJson('/api/v1/members?per_page=500')->assertJsonPath('meta.per_page', 100);
        $this->getJson('/api/v1/members?per_page=0')->assertJsonPath('meta.per_page', 20);
        $this->getJson('/api/v1/members?per_page=abc')->assertJsonPath('meta.per_page', 20);
    }

    public function test_deactivating_the_user_account_blocks_login(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        [$memberUser, $membership] = $this->makeHousingMember($housing, HousingRole::Member, [
            'username' => 'ali',
        ]);
        Sanctum::actingAs($admin);

        $update = $this->putJson('/api/v1/members/'.$membership->id, [
            'is_active' => false,
        ]);

        $this->assertSuccessEnvelope($update);
        $this->assertFalse($memberUser->fresh()->is_active);

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => 'ali',
            'password' => 'password',
        ]);

        $this->assertErrorEnvelope($login, 403, 'FORBIDDEN', 'inactive_account');
    }
}
