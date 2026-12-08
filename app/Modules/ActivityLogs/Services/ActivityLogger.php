<?php

namespace App\Modules\ActivityLogs\Services;

use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Modules\Members\Models\HousingMember;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLogger
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'api_token',
        'remember_token',
        'secret',
        'authorization',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        HousingMember $actor,
        ActivityAction $action,
        string $entityType,
        int $entityId,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null,
    ): ?ActivityLog {
        try {
            return ActivityLog::query()->create([
                'housing_id' => $actor->housing_id,
                'user_id' => $actor->user_id,
                'member_id' => $actor->id,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'old_values' => $this->withoutSecrets($oldValues),
                'new_values' => $this->withoutSecrets($newValues),
                'description' => $description,
            ]);
        } catch (Throwable $exception) {
            if (! app()->isProduction()) {
                throw $exception;
            }

            Log::warning('Activity log insert failed.', [
                'action' => $action->value,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<mixed>  $values
     * @return array<mixed>
     */
    private function withoutSecrets(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $clean = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->withoutSecrets($value) : $value;
        }

        return $clean;
    }
}
