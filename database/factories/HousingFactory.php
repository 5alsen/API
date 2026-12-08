<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Housing>
 */
class HousingFactory extends Factory
{
    protected $model = Housing::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Housing ####'),
            'description' => fake()->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
