<?php

namespace Tests\Feature\Modules\Housing;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class HousingTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_show_returns_the_callers_housing(): void
    {
        [$user, $housing] = $this->makeAdminHousing(['username' => 'ahmed'], ['name' => 'House A']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/housing');

        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('data.id', $housing->id);
        $response->assertJsonPath('data.name', 'House A');
        $response->assertJsonPath('meta', null);
    }

    public function test_user_without_a_membership_is_forbidden(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/housing');

        $this->assertErrorEnvelope($response, 403, 'FORBIDDEN', 'housing_required');
        $this->assertSame('You are not a member of any housing.', $response->json('message'));
    }

    public function test_unknown_housing_header_is_not_found(): void
    {
        [$user] = $this->makeAdminHousing([], ['name' => 'House A']);
        [, $other] = $this->makeAdminHousing([], ['name' => 'House B']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/housing', [
            'X-Housing-Id' => (string) $other->id,
        ]);

        $this->assertErrorEnvelope($response, 404, 'NOT_FOUND');
        $this->assertSame('Not found.', $response->json('message'));
    }

    public function test_single_housing_does_not_require_the_housing_header(): void
    {
        [$user, $housing] = $this->makeAdminHousing();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/housing');

        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('data.id', $housing->id);
    }

    public function test_multiple_housings_require_the_housing_header(): void
    {
        [$user, $first] = $this->makeAdminHousing([], ['name' => 'House A']);
        $second = Housing::factory()->create([
            'created_by' => $user->id,
            'name' => 'House B',
        ]);
        HousingMember::factory()->admin()->create([
            'housing_id' => $second->id,
            'user_id' => $user->id,
            'display_name' => $user->name,
        ]);
        Sanctum::actingAs($user);

        $missing = $this->getJson('/api/v1/housing');
        $this->assertErrorEnvelope($missing, 409, 'CONFLICT', 'housing_required');
        $this->assertSame('Multiple housings available. Specify X-Housing-Id.', $missing->json('message'));

        $selected = $this->getJson('/api/v1/housing', [
            'X-Housing-Id' => (string) $first->id,
        ]);
        $this->assertSuccessEnvelope($selected);
        $selected->assertJsonPath('data.id', $first->id);
        $selected->assertJsonPath('data.name', 'House A');
    }

    public function test_settings_returns_the_finance_configuration(): void
    {
        [$user, $housing] = $this->makeAdminHousing();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/housing/settings');

        $this->assertSuccessEnvelope($response);
        $response->assertExactJson([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'housing_id' => $housing->id,
                'currency' => config('finance.currency'),
                'money_scale' => config('finance.money_scale'),
                'quantity_scale' => config('finance.quantity_scale'),
                'rounding' => config('finance.rounding'),
                'equal_split' => config('finance.equal_split'),
                'debt_allocation' => config('finance.debt_allocation'),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    public function test_inactive_membership_is_housing_forbidden(): void
    {
        [$user] = $this->makeAdminHousing();
        $user->housingMembers()->update(['status' => 'inactive']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/housing');

        $this->assertErrorEnvelope($response, 403, 'FORBIDDEN', 'housing_forbidden');
        $this->assertSame('Your membership in this housing is not active.', $response->json('message'));
    }
}
