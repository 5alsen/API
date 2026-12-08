<?php

namespace App\Modules\Members\Services;

use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\MemberStatus;
use App\Shared\Exceptions\DomainException;

class MemberEligibility
{
    public function assertCanParticipate(HousingMember $member, int $housingId): void
    {
        if ($member->housing_id !== $housingId) {
            throw DomainException::businessRule(
                __('messages.invalid_member'),
                'invalid_member',
            );
        }

        if ($member->status !== MemberStatus::Active) {
            throw DomainException::businessRule(
                __('messages.inactive_member'),
                'inactive_member',
            );
        }
    }
}
