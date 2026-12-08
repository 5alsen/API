<?php

namespace App\Modules\Reports\Data;

readonly class TimeSeriesData
{
    /**
     * @param  array{from: ?string, to: ?string}  $period
     * @param  list<TimeSeriesPoint>  $series
     */
    public function __construct(
        public array $period,
        public string $grouping,
        public array $series,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'period' => $this->period,
            'grouping' => $this->grouping,
            'series' => array_map(fn (TimeSeriesPoint $point): array => $point->toArray(), $this->series),
        ];
    }
}
