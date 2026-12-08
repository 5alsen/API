<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HousingMember>
 */
class HousingMemberFactory extends Factory
{
    protected $model = HousingMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'housing_id' => Housing::factory(),
            'user_id' => User::factory(),
            'display_name' => fake()->name(),
            'role' => HousingRole::Member,
            'status' => MemberStatus::Active,
            'joined_at' => now(),
            'left_at' => null,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => HousingRole::Admin,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MemberStatus::Inactive,
        ]);
    }

    public function left(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MemberStatus::Left,
            'left_at' => now(),
        ]);
    }
}
