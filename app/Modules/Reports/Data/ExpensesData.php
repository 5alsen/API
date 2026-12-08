<?php

namespace App\Modules\Reports\Data;

readonly class ExpensesData
{
    /**
     * @param  array{from: ?string, to: ?string}  $period
     * @param  array{draft_count: int, confirmed_count: int, cancelled_count: int}  $byStatus
     * @param  list<array<string, int|string>>  $buckets
     */
    public function __construct(
        public array $period,
        public string $total,
        public array $byStatus,
        public string $grouping,
        public array $buckets,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $key = match ($this->grouping) {
            'week' => 'by_week',
            'day' => 'by_day',
            default => 'by_month',
        };

        return [
            'period' => $this->period,
            'total' => $this->total,
            'by_status' => $this->byStatus,
            'grouping' => $this->grouping,
            $key => $this->buckets,
        ];
    }
}
