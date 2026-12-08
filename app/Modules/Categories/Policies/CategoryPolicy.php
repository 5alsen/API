<?php

namespace App\Modules\Categories\Policies;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;

class CategoryPolicy
{
    public function view(User $user, Category $category): bool
    {
        return $user->belongsToHousing($category->housing_id);
    }

    public function create(User $user, Housing $housing): bool
    {
        return $user->isActiveAdminOf($housing->id);
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isActiveAdminOf($category->housing_id);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->isActiveAdminOf($category->housing_id);
    }
}
