<?php

namespace Tests\Feature\Modules\Authentication;

use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_login_succeeds_with_correct_credentials(): void
    {
        $user = $this->makeUser([
            'username' => 'ahmed',
            'name' => 'Ahmed',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => 'ahmed',
            'password' => 'password',
        ]);

        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('data.token_type', 'Bearer');
        $response->assertJsonPath('data.user.username', 'ahmed');
        $response->assertJsonPath('data.user.name', 'Ahmed');
        $this->assertNotEmpty($response->json('data.token'));
        $this->assertArrayNotHasKey('password', $response->json('data.user'));
        $this->assertArrayNotHasKey('remember_token', $response->json('data.user'));
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_login_rejects_unknown_username_and_wrong_password_with_the_same_message(): void
    {
        $user = $this->makeUser(['username' => 'ahmed']);

        $unknown = $this->postJson('/api/v1/auth/login', [
            'username' => 'missing-user',
            'password' => 'password',
        ]);
        $wrong = $this->postJson('/api/v1/auth/login', [
            'username' => 'ahmed',
            'password' => 'wrong-password',
        ]);

        $this->assertErrorEnvelope($unknown, 401, 'UNAUTHENTICATED', 'invalid_credentials');
        $this->assertErrorEnvelope($wrong, 401, 'UNAUTHENTICATED', 'invalid_credentials');
        $this->assertSame($unknown->json('message'), $wrong->json('message'));
        $this->assertSame('These credentials do not match our records.', $wrong->json('message'));
        $this->assertStringNotContainsString($user->username, $wrong->getContent());
        $this->assertStringNotContainsString('password', $wrong->json('message'));
    }

    public function test_login_rejects_inactive_account(): void
    {
        $this->makeUser([
            'username' => 'ahmed',
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => 'ahmed',
            'password' => 'password',
        ]);

        $this->assertErrorEnvelope($response, 403, 'FORBIDDEN', 'inactive_account');
        $this->assertSame('This account is inactive.', $response->json('message'));
    }

    public function test_me_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $this->assertErrorEnvelope($response, 401, 'UNAUTHENTICATED');
        $this->assertNull($response->json('sub_code'));
    }

    public function test_logout_deletes_only_the_current_token(): void
    {
        $user = $this->makeUser();
        $current = $user->createToken('api');
        $other = $user->createToken('other');

        $response = $this->withToken($current->plainTextToken)
            ->postJson('/api/v1/auth/logout');

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Logged out.', $response->json('message'));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $current->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $other->accessToken->id]);

        $this->app['auth']->forgetGuards();

        $this->withToken($current->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withToken($other->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk();
    }

    public function test_change_password_replaces_the_token_and_stores_a_hash(): void
    {
        $user = $this->makeUser(['username' => 'ahmed']);
        $token = $user->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/v1/auth/change-password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $this->assertSuccessEnvelope($response);
        $this->assertSame('Password changed.', $response->json('message'));
        $this->assertNotSame($token, $response->json('data.token'));
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertArrayNotHasKey('password', $response->json('data.user'));
        $this->assertArrayNotHasKey('remember_token', $response->json('data.user'));

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($response->json('data.token'))->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_change_password_rejects_the_wrong_current_password(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('api')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/v1/auth/change-password', [
            'current_password' => 'not-the-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
        $response->assertJsonPath('errors.current_password.0', 'The current password is incorrect.');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_inactive_membership_can_still_log_in_because_login_ignores_member_status(): void
    {
        [$user, $housing] = $this->makeAdminHousing(['username' => 'ahmed']);
        $user->housingMembers()->where('housing_id', $housing->id)->update([
            'status' => MemberStatus::Inactive->value,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => 'ahmed',
            'password' => 'password',
        ]);

        $this->assertSuccessEnvelope($response);
    }
}
