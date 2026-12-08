<?php

namespace Tests\Feature\Modules\ActivityLogs;

use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Modules\ActivityLogs\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class ActivityLoggerTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_it_writes_the_actor_and_strips_sensitive_keys(): void
    {
        [, , $actor] = $this->makeAdminHousing();

        $log = app(ActivityLogger::class)->log(
            $actor,
            ActivityAction::MemberUpdated,
            'HousingMember',
            $actor->id,
            oldValues: [
                'display_name' => 'Before',
                'password' => 'old-secret',
                'nested' => ['token' => 'old-token', 'name' => 'Kept'],
            ],
            newValues: [
                'display_name' => 'After',
                'password' => 'new-secret',
                'password_confirmation' => 'new-secret',
                'token' => 'plain-token',
                'api_token' => 'api-token',
                'remember_token' => 'remember',
                'secret' => 'hidden',
                'authorization' => 'Bearer hidden',
            ],
            description: 'تم تحديث العضو "After".',
        );

        $this->assertInstanceOf(ActivityLog::class, $log);
        $this->assertSame($actor->housing_id, $log->housing_id);
        $this->assertSame($actor->user_id, $log->user_id);
        $this->assertSame($actor->id, $log->member_id);
        $this->assertSame(ActivityAction::MemberUpdated, $log->action);
        $this->assertSame('HousingMember', $log->entity_type);
        $this->assertSame($actor->id, $log->entity_id);
        $this->assertSame('Before', $log->old_values['display_name']);
        $this->assertSame('Kept', $log->old_values['nested']['name']);
        $this->assertArrayNotHasKey('password', $log->old_values);
        $this->assertArrayNotHasKey('token', $log->old_values['nested']);
        $this->assertSame(['display_name' => 'After'], $log->new_values);
        $this->assertNull($log->updated_at ?? null);

        $stored = json_encode($log->fresh()->only(['old_values', 'new_values']));
        $this->assertStringNotContainsString('old-secret', $stored);
        $this->assertStringNotContainsString('new-secret', $stored);
        $this->assertStringNotContainsString('plain-token', $stored);
        $this->assertStringNotContainsString('api-token', $stored);
        $this->assertStringNotContainsString('remember', $stored);
    }

    public function test_a_row_cannot_be_updated_or_deleted(): void
    {
        [, , $actor] = $this->makeAdminHousing();
        $log = app(ActivityLogger::class)->log(
            $actor,
            ActivityAction::CategoryCreated,
            'Category',
            1,
            newValues: ['name' => 'Meals'],
        );

        try {
            $log->delete();
            $this->fail('delete should throw');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        try {
            $log->forceDelete();
            $this->fail('forceDelete should throw');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertSame(1, ActivityLog::query()->count());
    }
}
