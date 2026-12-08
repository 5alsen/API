<?php

namespace Tests\Feature\Modules\Purchases\Concerns;

trait InteractsWithPurchases
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function purchasePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Weekly groceries',
            'purchased_at' => '2026-12-01 10:00:00',
            'notes' => 'Market',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function itemPayload(int $categoryId, array $overrides = []): array
    {
        return array_merge([
            'category_id' => $categoryId,
            'product_name' => 'Rice',
            'quantity' => '1.000',
            'unit_price' => '10.00',
        ], $overrides);
    }
}
