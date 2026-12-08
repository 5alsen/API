<?php

namespace App\Modules\Reports\Support;

use Illuminate\Support\Carbon;

/**
 * Applied reporting window.
 *
 * Non-series endpoints default to all time. A missing bound stays open.
 * Series endpoints default to the last 30 days (today and the 29 days
 * before it) when neither bound is sent. A lone start runs through today.
 */
final class ReportWindow
{
    public function __construct(
        public readonly ?Carbon $from,
        public readonly ?Carbon $to,
    ) {}

    public static function make(bool $timeSeries, ?string $from, ?string $to): self
    {
        $start = ($from !== null && $from !== '') ? Carbon::parse($from)->startOfDay() : null;
        $end = ($to !== null && $to !== '') ? Carbon::parse($to)->endOfDay() : null;

        if ($timeSeries && $start === null && $end === null) {
            $end = Carbon::today()->endOfDay();
            $start = Carbon::today()->subDays(29)->startOfDay();
        } elseif ($start !== null && $end === null) {
            $end = Carbon::today()->endOfDay();
        }

        return new self($start, $end);
    }

    public function fromDate(): ?string
    {
        return $this->from?->toDateString();
    }

    public function toDate(): ?string
    {
        return $this->to?->toDateString();
    }

    /**
     * @return array{from: ?string, to: ?string}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->fromDate(),
            'to' => $this->toDate(),
        ];
    }
}
