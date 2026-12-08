<?php

namespace Tests\Feature\Acceptance;

use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Modules\ActivityLogs\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class ActivityLogRedactionTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_old_and_new_values_drop_secrets_including_nested_keys(): void
    {
        [, , $member] = $this->makeAdminHousing(['name' => 'Auditor']);

        $log = app(ActivityLogger::class)->log(
            $member,
            ActivityAction::MemberUpdated,
            'User',
            $member->user_id,
            oldValues: [
                'name' => 'Before',
                'password' => 'secret-old',
                'password_confirmation' => 'secret-old',
            ],
            newValues: [
                'name' => 'After',
                'token' => 'plain-token',
                'api_token' => 'api-token',
                'authorization' => 'Bearer secret',
                'profile' => [
                    'remember_token' => 'remember-me',
                    'secret' => 'nested-secret',
                    'display' => 'visible',
                ],
            ],
            description: 'Redaction check',
        );

        $this->assertInstanceOf(ActivityLog::class, $log);
        $this->assertSame('Before', $log->old_values['name']);
        $this->assertArrayNotHasKey('password', $log->old_values);
        $this->assertArrayNotHasKey('password_confirmation', $log->old_values);
        $this->assertSame('After', $log->new_values['name']);
        $this->assertArrayNotHasKey('token', $log->new_values);
        $this->assertArrayNotHasKey('api_token', $log->new_values);
        $this->assertArrayNotHasKey('authorization', $log->new_values);
        $this->assertSame('visible', $log->new_values['profile']['display']);
        $this->assertArrayNotHasKey('remember_token', $log->new_values['profile']);
        $this->assertArrayNotHasKey('secret', $log->new_values['profile']);

        $stored = json_encode(ActivityLog::query()->findOrFail($log->id)->only(['old_values', 'new_values']));
        $this->assertIsString($stored);
        foreach (['secret-old', 'plain-token', 'api-token', 'Bearer secret', 'remember-me', 'nested-secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $stored);
        }
    }
}
