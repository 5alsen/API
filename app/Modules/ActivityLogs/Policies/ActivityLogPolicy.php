<?php

namespace App\Modules\ActivityLogs\Policies;

use App\Models\User;
use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Modules\Housing\Models\Housing;

class ActivityLogPolicy
{
    public function viewAny(User $user, Housing $housing): bool
    {
        return $user->isActiveAdminOf($housing->id);
    }

    public function view(User $user, ActivityLog $log): bool
    {
        return $user->isActiveAdminOf($log->housing_id);
    }
}
