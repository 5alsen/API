<?php

namespace Tests\Feature\Modules\ActivityLogs;

use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Modules\ActivityLogs\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class ActivityLogSensitiveDataTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_password_and_token_never_land_in_old_or_new_values(): void
    {
        [$admin, $housing, $actor] = $this->makeAdminHousing();
        [, $membership] = $this->makeHousingMember($housing);
        Sanctum::actingAs($admin);

        $password = 'N0t-stored-secret-99';
        $updated = $this->putJson('/api/v1/members/'.$membership->id, [
            'password' => $password,
            'display_name' => 'Renamed',
        ]);
        $this->assertSuccessEnvelope($updated);

        $row = ActivityLog::query()->where('action', 'member.updated')->firstOrFail();
        $stored = json_encode([
            'old_values' => $row->old_values,
            'new_values' => $row->new_values,
        ]);

        $this->assertStringNotContainsString($password, $stored);
        $this->assertStringNotContainsString('password', $stored);
        $this->assertStringNotContainsString('token', $stored);
        $this->assertArrayNotHasKey('password', $row->old_values);
        $this->assertArrayNotHasKey('password', $row->new_values);
        $this->assertSame('Renamed', $row->new_values['display_name']);

        $direct = app(ActivityLogger::class)->log(
            $actor,
            ActivityAction::MemberUpdated,
            'HousingMember',
            $membership->id,
            oldValues: ['token' => 'plain-token-xyz', 'display_name' => 'Before'],
            newValues: [
                'api_token' => 'api-token-xyz',
                'remember_token' => 'remember-token-xyz',
                'authorization' => 'Bearer secret-xyz',
                'display_name' => 'After',
            ],
        );

        $directStored = json_encode($direct->fresh()->only(['old_values', 'new_values']));
        $this->assertStringNotContainsString('plain-token-xyz', $directStored);
        $this->assertStringNotContainsString('api-token-xyz', $directStored);
        $this->assertStringNotContainsString('remember-token-xyz', $directStored);
        $this->assertStringNotContainsString('secret-xyz', $directStored);
        $this->assertSame('After', $direct->new_values['display_name']);
    }
}
