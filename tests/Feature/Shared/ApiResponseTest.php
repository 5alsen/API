<?php

namespace Tests\Feature\Shared;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Exceptions\DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/v1/testing/business-rule', function () {
            throw DomainException::businessRule('A business rule failed.');
        });

        Route::get('/api/v1/testing/business-rule-coded', function () {
            throw DomainException::businessRule('A business rule failed.', 'last_admin');
        });

        Route::get('/api/v1/testing/conflict', function () {
            throw DomainException::conflict('The record already exists.');
        });

        Route::get('/api/v1/testing/server-error', function () {
            throw new \RuntimeException('secret boom');
        });

        Route::get('/api/v1/testing/legacy-business-rule', function () {
            throw new BusinessRuleException('The housing must keep at least one active administrator.', 422, 'last_admin');
        });
    }

    public function test_success_single_shape(): void
    {
        [$user, $housing] = $this->member();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/housing');

        $response->assertOk();
        $response->assertExactJson([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'id' => $housing->id,
                'name' => $housing->name,
                'description' => $housing->description,
                'created_by' => $housing->created_by,
                'created_at' => $housing->created_at->toJSON(),
                'updated_at' => $housing->updated_at->toJSON(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    public function test_success_paginated_shape(): void
    {
        [$user, $housing] = $this->member();
        $category = Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'Meals',
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk();
        $response->assertExactJson([
            'success' => true,
            'message' => 'OK',
            'data' => [
                [
                    'id' => $category->id,
                    'housing_id' => $housing->id,
                    'name' => 'Meals',
                    'description' => $category->description,
                    'icon' => $category->icon,
                    'color' => $category->color,
                    'is_active' => true,
                    'created_at' => $category->created_at->toJSON(),
                    'updated_at' => $category->updated_at->toJSON(),
                ],
            ],
            'meta' => [
                'current_page' => 1,
                'per_page' => 20,
                'total' => 1,
                'last_page' => 1,
                'from' => 1,
                'to' => 1,
            ],
            'errors' => null,
        ]);
    }

    public function test_validation_error_shape(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422);
        $response->assertExactJson([
            'success' => false,
            'message' => 'The username field is required. (and 1 more error)',
            'data' => null,
            'meta' => null,
            'errors' => [
                'username' => ['The username field is required.'],
                'password' => ['The password field is required.'],
            ],
            'code' => 'VALIDATION_ERROR',
            'sub_code' => null,
        ]);
    }

    public function test_unauthenticated_shape(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertUnauthorized();
        $response->assertExactJson([
            'success' => false,
            'message' => 'Unauthenticated.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'UNAUTHENTICATED',
            'sub_code' => null,
        ]);
    }

    public function test_forbidden_shape(): void
    {
        [, $housing] = $this->member();
        $member = User::factory()->create();
        HousingMember::factory()->create([
            'housing_id' => $housing->id,
            'user_id' => $member->id,
        ]);
        Sanctum::actingAs($member);

        $response = $this->postJson('/api/v1/categories', [
            'name' => 'Drinks',
        ]);

        $response->assertForbidden();
        $response->assertExactJson([
            'success' => false,
            'message' => 'This action is unauthorized.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'FORBIDDEN',
            'sub_code' => null,
        ]);
    }

    public function test_not_found_shape(): void
    {
        [$user] = $this->member();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/members/999999');

        $response->assertNotFound();
        $response->assertExactJson([
            'success' => false,
            'message' => 'Not found.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'NOT_FOUND',
            'sub_code' => null,
        ]);
    }

    public function test_business_rule_shape(): void
    {
        $response = $this->getJson('/api/v1/testing/business-rule');

        $response->assertStatus(422);
        $response->assertExactJson([
            'success' => false,
            'message' => 'A business rule failed.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'BUSINESS_RULE_VIOLATION',
            'sub_code' => null,
        ]);
    }

    public function test_legacy_business_rule_exception_uses_the_envelope(): void
    {
        $response = $this->getJson('/api/v1/testing/legacy-business-rule');

        $response->assertStatus(422);
        $response->assertJsonPath('success', false);
        $response->assertJsonPath('code', 'BUSINESS_RULE_VIOLATION');
        $response->assertJsonPath('message', 'The housing must keep at least one active administrator.');
        $response->assertJsonPath('errors', null);
        $response->assertJsonPath('sub_code', 'last_admin');
    }

    public function test_conflict_shape(): void
    {
        $response = $this->getJson('/api/v1/testing/conflict');

        $response->assertStatus(409);
        $response->assertExactJson([
            'success' => false,
            'message' => 'The record already exists.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'CONFLICT',
            'sub_code' => null,
        ]);
    }

    public function test_server_error_hides_message_in_production(): void
    {
        $visible = $this->getJson('/api/v1/testing/server-error');

        $visible->assertStatus(500);
        $visible->assertExactJson([
            'success' => false,
            'message' => 'secret boom',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'SERVER_ERROR',
            'sub_code' => null,
        ]);

        $this->app['env'] = 'production';

        $hidden = $this->getJson('/api/v1/testing/server-error');

        $hidden->assertStatus(500);
        $hidden->assertExactJson([
            'success' => false,
            'message' => 'Server error.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'SERVER_ERROR',
            'sub_code' => null,
        ]);
        $this->assertStringNotContainsString('secret boom', $hidden->getContent());
    }

    public function test_business_rule_includes_sub_code(): void
    {
        $response = $this->getJson('/api/v1/testing/business-rule-coded');

        $response->assertStatus(422);
        $response->assertExactJson([
            'success' => false,
            'message' => 'A business rule failed.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'BUSINESS_RULE_VIOLATION',
            'sub_code' => 'last_admin',
        ]);
    }

    public function test_login_wrong_password_uses_invalid_credentials_sub_code(): void
    {
        User::factory()->create([
            'username' => 'ahmed',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => 'ahmed',
            'password' => 'wrong-password',
        ]);

        $response->assertUnauthorized();
        $response->assertExactJson([
            'success' => false,
            'message' => 'These credentials do not match our records.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'UNAUTHENTICATED',
            'sub_code' => 'invalid_credentials',
        ]);
    }

    public function test_last_admin_guard_returns_original_sub_code(): void
    {
        $admin = User::factory()->create(['password' => 'password']);
        $housing = Housing::factory()->create(['created_by' => $admin->id]);
        $membership = HousingMember::factory()->admin()->create([
            'housing_id' => $housing->id,
            'user_id' => $admin->id,
            'display_name' => $admin->name,
        ]);
        Sanctum::actingAs($admin);

        $response = $this->patchJson('/api/v1/members/'.$membership->id.'/status', [
            'status' => 'inactive',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'BUSINESS_RULE_VIOLATION');
        $response->assertJsonPath('sub_code', 'last_admin');
        $response->assertJsonPath('message', 'The housing must keep at least one active administrator.');
    }

    public function test_rate_limit_returns_rate_limited_code(): void
    {
        $response = null;

        for ($attempt = 0; $attempt < 11; $attempt++) {
            $response = $this->postJson('/api/v1/auth/login', [
                'username' => 'rate-limited-user',
                'password' => 'wrong-password',
            ]);
        }

        $response->assertStatus(429);
        $response->assertExactJson([
            'success' => false,
            'message' => 'Too many requests. Please try again shortly.',
            'data' => null,
            'meta' => null,
            'errors' => null,
            'code' => 'RATE_LIMITED',
            'sub_code' => null,
        ]);
    }

    /**
     * @return array{0: User, 1: Housing}
     */
    private function member(): array
    {
        $user = User::factory()->create();
        $housing = Housing::factory()->create([
            'created_by' => $user->id,
        ]);

        HousingMember::factory()->create([
            'housing_id' => $housing->id,
            'user_id' => $user->id,
            'display_name' => $user->name,
        ]);

        return [$user, $housing];
    }
}
