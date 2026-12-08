<?php

namespace App\Modules\Settlements\Enums;

enum SettlementStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.settlement_status.'.$this->value);
    }
}
