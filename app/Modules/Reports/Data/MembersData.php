<?php

namespace App\Modules\Reports\Data;

readonly class MembersData
{
    /**
     * @param  array{from: ?string, to: ?string}  $period
     * @param  list<MemberRow>  $members
     */
    public function __construct(
        public array $period,
        public array $members,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'period' => $this->period,
            'members' => array_map(fn (MemberRow $row): array => $row->toArray(), $this->members),
        ];
    }
}
