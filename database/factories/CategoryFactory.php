<?php

namespace Database\Factories;

use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'housing_id' => Housing::factory(),
            'name' => fake()->unique()->bothify('Category ####'),
            'description' => null,
            'icon' => null,
            'color' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
