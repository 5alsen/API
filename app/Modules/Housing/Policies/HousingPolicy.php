<?php

namespace App\Modules\Housing\Policies;

use App\Models\User;
use App\Modules\Housing\Models\Housing;

class HousingPolicy
{
    public function view(User $user, Housing $housing): bool
    {
        return $user->belongsToHousing($housing->id);
    }
}
