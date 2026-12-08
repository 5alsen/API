<?php

namespace App\Modules\Reports\Data;

readonly class CategoriesData
{
    /**
     * @param  array{from: ?string, to: ?string}  $period
     * @param  list<CategoryRow>  $categories
     */
    public function __construct(
        public array $period,
        public string $total,
        public array $categories,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'period' => $this->period,
            'total' => $this->total,
            'categories' => array_map(fn (CategoryRow $row): array => $row->toArray(), $this->categories),
        ];
    }
}
