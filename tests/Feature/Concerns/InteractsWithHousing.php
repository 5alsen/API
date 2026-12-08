<?php

namespace Tests\Feature\Concerns;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\HousingRole;

trait InteractsWithHousing
{
    protected function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => 'password',
        ], $attributes));
    }

    /**
     * @return array{0: User, 1: Housing, 2: HousingMember}
     */
    protected function makeAdminHousing(array $userAttributes = [], array $housingAttributes = []): array
    {
        $user = $this->makeUser($userAttributes);
        $housing = Housing::factory()->create(array_merge([
            'created_by' => $user->id,
        ], $housingAttributes));
        $member = HousingMember::factory()->admin()->create([
            'housing_id' => $housing->id,
            'user_id' => $user->id,
            'display_name' => $user->name,
        ]);

        return [$user, $housing, $member];
    }

    /**
     * @return array{0: User, 1: HousingMember}
     */
    protected function makeHousingMember(Housing $housing, HousingRole $role = HousingRole::Member, array $userAttributes = []): array
    {
        $user = $this->makeUser($userAttributes);
        $membership = HousingMember::factory()->create([
            'housing_id' => $housing->id,
            'user_id' => $user->id,
            'display_name' => $user->name,
            'role' => $role,
        ]);

        return [$user, $membership];
    }
}
