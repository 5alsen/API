<?php

namespace Database\Factories\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Shared\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseItem>
 */
class PurchaseItemFactory extends Factory
{
    protected $model = PurchaseItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_id' => Purchase::factory(),
            'category_id' => Category::factory(),
            'product_name' => fake()->words(2, true),
            'quantity' => '1.000',
            'unit_price' => '10.00',
            'total_price' => '10.00',
            'notes' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (PurchaseItem $item): void {
            $item->total_price = Money::lineTotal((string) $item->quantity, (string) $item->unit_price)->amount();
        });
    }
}
