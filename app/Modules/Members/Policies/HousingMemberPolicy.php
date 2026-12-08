<?php

namespace App\Modules\Members\Policies;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;

class HousingMemberPolicy
{
    public function view(User $user, HousingMember $member): bool
    {
        return $user->belongsToHousing($member->housing_id);
    }

    public function create(User $user, Housing $housing): bool
    {
        return $user->isActiveAdminOf($housing->id);
    }

    public function update(User $user, HousingMember $member): bool
    {
        return $user->isActiveAdminOf($member->housing_id);
    }
}
