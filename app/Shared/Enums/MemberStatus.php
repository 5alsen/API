<?php

namespace App\Shared\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Left = 'left';
}
