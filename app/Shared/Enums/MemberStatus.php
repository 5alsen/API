<?php

namespace App\Shared\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Left = 'left';

    public function label(): string
    {
        return __('enums.member_status.'.$this->value);
    }
}
