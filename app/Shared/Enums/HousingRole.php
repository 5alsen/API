<?php

namespace App\Shared\Enums;

enum HousingRole: string
{
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return __('enums.member_role.'.$this->value);
    }
}
