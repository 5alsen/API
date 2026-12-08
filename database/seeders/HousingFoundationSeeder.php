<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HousingFoundationSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private array $categories = [
        'Food',
        'Meals',
        'Drinks',
        'Sweets',
        'Snacks',
        'Breakfast',
        'Groceries',
        'Other',
    ];

    public function run(): void
    {
        $username = Str::lower((string) env('SEED_ADMIN_USERNAME', 'admin'));

        $user = User::query()->firstOrCreate(
            ['username' => $username],
            [
                'name' => env('SEED_ADMIN_NAME', 'Administrator'),
                'password' => env('SEED_ADMIN_PASSWORD', 'password'),
                'is_active' => true,
            ],
        );

        $housing = Housing::query()->firstOrCreate(
            ['name' => env('SEED_HOUSING_NAME', '5alsen')],
            [
                'description' => 'Shared household',
                'created_by' => $user->id,
            ],
        );

        HousingMember::query()->firstOrCreate(
            [
                'housing_id' => $housing->id,
                'user_id' => $user->id,
            ],
            [
                'display_name' => $user->name,
                'role' => HousingRole::Admin,
                'status' => MemberStatus::Active,
                'joined_at' => now(),
            ],
        );

        foreach ($this->categories as $name) {
            Category::query()->firstOrCreate(
                [
                    'housing_id' => $housing->id,
                    'name' => $name,
                ],
                [
                    'is_active' => true,
                ],
            );
        }
    }
}
